<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Package;
use App\Models\PaymentGateway;
use App\Services\Billing\FullMonth;
use App\Services\Billing\MerchantRenewal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ClientRenewController extends Controller
{
    public static function price(Customer $customer): ?float
    {
        abort_unless($customer->package && $customer->status !== 'pending_activation'
            && in_array($customer->status, FullMonth::PORTAL_STATUSES, true), 403);
        $user = auth()->user();
        if (!$user->isAccountReseller()) {
            return null;
        }
        $price = DB::table('package_user')->where(['user_id'=>$user->id,'package_id'=>$customer->package_id])->value('sell_price');
        abort_unless($price !== null && $price >= 0 && $user->can($customer->connection_type.'.users')
            && DB::table('user_zone')->where(['user_id'=>$user->id,'zone_id'=>$customer->zone_id])->exists(), 403);
        return (float) $price;
    }

    public function show(Request $request, Customer $customer, string $mode)
    {
        $price = self::price($customer);
        $quote = FullMonth::quote($customer);
        $start = max(Package::calendarNow()->toDateString(), $quote['previous']);
        $token = Str::random(40);
        $gateways = collect();
        if ($mode === 'online') {
            $gateways = PaymentGateway::enabled()->where('is_sandbox', false)
                ->whereIn('name', MerchantRenewal::METHODS)->orderBy('sort_order')->get()
                ->filter(fn ($g) => MerchantRenewal::hosted($g) || !empty($g->config['instructions']));
            $request->session()->put("merchant.$customer->id", compact('token','quote'));
        }
        return view('admin.customers.client-renew', compact('customer','price','quote','mode','start','token','gateways'));
    }

    public function online(Request $request, Customer $customer, MerchantRenewal $service)
    {
        $price = self::price($customer);
        $data = $request->validate([
            'token'=>'required|string', 'gateway'=>'required|integer',
            'reference'=>'nullable|string|regex:/^[a-zA-Z0-9_-]{4,100}$/',
            'email'=>'nullable|email|max:100',
        ]);
        $preview = $request->session()->pull("merchant.$customer->id");
        abort_unless($preview && hash_equals($preview['token'], $data['token']), 419);
        if ($preview['quote'] !== FullMonth::quote($customer)) {
            return back()->withErrors(['quote'=>'Review the updated bill.']);
        }
        $gateway = PaymentGateway::findOrFail($data['gateway']);
        $hosted = MerchantRenewal::hosted($gateway);
        if ($hosted) {
            $request->validate(['email'=>'required|email']);
        }
        $id = $service->start($customer, $gateway, $data['reference'] ?? null);
        if ($hosted) {
            try {
                return redirect()->away($service->checkout($id, $customer, $gateway, $data['email']));
            } catch (\Illuminate\Http\Client\ConnectionException) {
                return back()->withErrors(['gateway'=>'Checkout unavailable. Please try again.']);
            }
        }
        return ($price === null ? to_route('admin.customers.show',$customer) : to_route('admin.operator'))
            ->with('success','Payment submitted for merchant verification.');
    }
}
