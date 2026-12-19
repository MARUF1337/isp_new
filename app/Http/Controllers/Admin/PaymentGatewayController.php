<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\PaymentGateway;
use Illuminate\Http\Request;

class PaymentGatewayController extends Controller
{
    public function index()
    {
        return view('admin.gateways.index', [
            'gateways' => PaymentGateway::orderBy('sort_order')->get(),
        ]);
    }

    public function update(Request $request, PaymentGateway $gateway)
    {
        $rules = [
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
        $existing = $gateway->credentials ?? [];
        $incoming = $data['credentials'] ?? [];
        foreach ($incoming as $k => $v) {
            if ($v !== null && $v !== '') {
                $existing[$k] = $v;
            }
        }
        $update['credentials'] = $existing;

        $gateway->update($update);

        return back()->with('success', "{$gateway->display_name} updated.");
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
