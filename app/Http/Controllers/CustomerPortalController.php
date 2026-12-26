<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\PaymentGateway;
use App\Services\Billing\MerchantRenewal;
use App\Services\Billing\BillingEngine;
use App\Services\Billing\FullMonth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CustomerPortalController extends Controller
{
    private function account(Request $request, bool $lock = false): ?Customer
    {
        $id = $request->session()->get('portal.id');
        if (!$id) {
            return null;
        }
        $customer = Customer::with('package')->when($lock, fn ($q) => $q->lockForUpdate())->find($id);
        return $customer && $customer->portal_password
            && hash_equals($request->session()->get('portal.signature', ''), hash('sha256', $customer->portal_password))
            ? $customer : null;
    }

    public function login(Request $request)
    {
        $data = $request->validate(['customer_id' => 'required|string|max:100', 'password' => 'required|string|max:72']);
        $customer = Customer::where('customer_id', $data['customer_id'])->first();
        if (!$customer?->portal_password || !Hash::check($data['password'], $customer->portal_password)) {
            return back()->withErrors(['login' => 'Invalid customer ID or password.']);
        }
        $request->session()->regenerate();
        $request->session()->put('portal', ['id' => $customer->id, 'signature' => hash('sha256', $customer->portal_password)]);
        return to_route('portal.show');
    }

    public function show(Request $request)
    {
        $customer = $this->account($request);
        $quote = $customer ? FullMonth::quote($customer) : null;
        $token = Str::random(40);
        $request->session()->put('portal.preview', compact('quote', 'token'));
        $gateways = $customer ? PaymentGateway::enabled()->where('is_sandbox', false)
            ->whereIn('name', MerchantRenewal::METHODS)->orderBy('sort_order')->get()
            ->filter(fn ($g) => MerchantRenewal::hosted($g) || !empty($g->config['instructions'])) : collect();
        $orders = $customer ? DB::table('merchant_renewals')->where('customer_id', $customer->id)->latest()->limit(5)->get() : collect();
        return response()->view('portal', compact('customer', 'quote', 'token', 'gateways', 'orders'))->header('Cache-Control', 'no-store');
    }

    public function renew(Request $request, BillingEngine $billing)
    {
        $preview = $request->session()->pull('portal.preview');
        abort_unless($preview && hash_equals($preview['token'], $request->string('token')->toString()), 419);
        DB::transaction(function () use ($request, $preview, $billing) {
            $customer = $this->account($request, true);
            abort_unless($customer && in_array($customer->status, FullMonth::PORTAL_STATUSES, true), 403);
            if (FullMonth::quote($customer) !== $preview['quote']) {
                throw ValidationException::withMessages(['quote' => 'Account details changed. Please review the updated bill.']);
            }
            FullMonth::renew($customer, $billing, 'wallet');
        });
        return to_route('portal.show')->with('success', 'Full Month payment completed.');
    }

    public function merchant(Request $request, MerchantRenewal $service)
    {
        $data = $request->validate([
            'token' => 'required|string', 'gateway' => 'required|integer',
            'reference' => 'nullable|string|regex:/^[a-zA-Z0-9_-]{4,100}$/',
            'email' => 'nullable|email|max:100',
        ]);
        $preview = $request->session()->pull('portal.preview');
        abort_unless($preview && hash_equals($preview['token'], $data['token']), 419);
        $customer = $this->account($request);
        abort_unless($customer && in_array($customer->status, FullMonth::PORTAL_STATUSES, true), 403);
        if (FullMonth::quote($customer) !== $preview['quote']) {
            return to_route('portal.show')->withErrors(['quote' => 'Review the updated bill.']);
        }
        $gateway = PaymentGateway::findOrFail($data['gateway']);
        if (MerchantRenewal::hosted($gateway)) {
            $request->validate(['email' => 'required|email']);
        }
        $id = $service->start($customer, $gateway, $data['reference'] ?? null);
        if (MerchantRenewal::hosted($gateway)) {
            try {
                return redirect()->away($service->checkout($id, $customer, $gateway, $data['email']));
            } catch (\Illuminate\Http\Client\ConnectionException) {
                return to_route('portal.show')->withErrors(['gateway' => 'Checkout unavailable. Please try again.']);
            }
        }
        return to_route('portal.show')->with('success', 'Payment submitted for merchant verification.');
    }

    public function callback(Request $request, MerchantRenewal $service)
    {
        $data = $request->validate(['tran_id' => 'required|ulid', 'val_id' => 'required|string|max:100']);
        $service->verify($data['tran_id'], $data['val_id']);
        return response('Payment verified. <a href="'.route('portal.show').'">Return to portal</a>');
    }

    public function logout(Request $request)
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return to_route('portal.show');
    }
}
