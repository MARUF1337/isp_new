<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Billing\MerchantRenewal;
use Illuminate\Support\Facades\DB;
use App\Models\PaymentGateway;
use Illuminate\Http\Request;

class PaymentGatewayController extends Controller
{
    public function index()
    {
        abort_unless(auth()->user()->hasAnyRole(['admin', 'super-admin']), 403);
        return view('admin.gateways.index', [
            'orders' => DB::table('merchant_renewals as m')->join('customers as c', 'c.id', '=', 'm.customer_id')
                ->where('m.status', 'pending')->select('m.*','c.customer_id as account','c.full_name')->oldest('m.created_at')->paginate(30),
            'gateways' => PaymentGateway::orderBy('sort_order')->get(),
        ]);
    }

    public function update(Request $request, PaymentGateway $gateway)
    {
        abort_unless($request->user()->hasAnyRole(['admin', 'super-admin']), 403);
        $rules = [
            'instructions' => 'nullable|string|max:500',
            'is_enabled' => 'nullable|boolean',
            'is_sandbox' => 'nullable|boolean',
            'display_name' => 'required|string|max:100',
            'sort_order' => 'nullable|integer|min:0',
        ];

        // Each gateway has its own credential fields; all optional so merchants can save partial config.
        foreach ($this->credentialFields($gateway->name) as $field) {
            $rules["credentials.{$field}"] = 'nullable|string|max:500';
        }

        $data = $request->validate($rules);

        $update = [
            'display_name' => $data['display_name'],
            'is_enabled' => $request->boolean('is_enabled'),
            'is_sandbox' => $request->boolean('is_sandbox'),
            'sort_order' => $data['sort_order'] ?? $gateway->sort_order,
        ];

        // Merge credentials: keep existing when field left blank (never blank out a stored secret by accident)
        $existing = $gateway->config ?? [];
        $incoming = $data['credentials'] ?? [];
        foreach ($incoming as $k => $v) {
            if ($v !== null && $v !== '') {
                $existing[$k] = $v;
            }
        }
        $existing['instructions'] = $data['instructions'] ?? null;
        $update['config'] = $existing;

        $gateway->update($update);

        return back()->with('success', "{$gateway->display_name} updated.");
    }

    public function review(Request $request, string $order, MerchantRenewal $service)
    {
        abort_unless($request->user()->hasAnyRole(['admin', 'super-admin']), 403);
        $request->validate(['decision' => 'required|in:approve,reject']);
        if ($request->decision === 'approve') {
            $service->complete($order);
        } else {
            DB::table('merchant_renewals')->where('id', $order)->where('status', 'pending')->update([
                'status' => 'rejected', 'reviewed_by' => auth()->id(), 'updated_at' => now(),
            ]);
        }
        return back()->with('success', 'Payment review saved.');
    }

    /** Credential fields per gateway. Keys never rendered in views. */
    protected function credentialFields(string $name): array
    {
        return match ($name) {
            'bkash' => ['app_key', 'app_secret', 'username', 'password'],
            'nagad' => ['merchant_id', 'private_key', 'public_key'],
            'rocket' => ['merchant_id', 'username', 'password'],
            'aamarpay' => ['store_id', 'signature_key'],
            'shurjopay' => ['username', 'password', 'prefix'],
            'sslcommerz' => ['store_id', 'store_password'],
            default => ['api_key'],
        };
    }
}
