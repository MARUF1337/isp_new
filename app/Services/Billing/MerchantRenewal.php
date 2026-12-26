<?php

namespace App\Services\Billing;

use App\Models\Customer;
use App\Models\PaymentGateway;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MerchantRenewal
{
    public const METHODS = ['bkash','nagad','rocket','sslcommerz','aamarpay','shurjopay'];

    public function __construct(private BillingEngine $billing) {}

    public static function hosted(PaymentGateway $gateway): bool
    {
        return $gateway->name === 'sslcommerz' && !$gateway->is_sandbox
            && !empty($gateway->config['store_id']) && !empty($gateway->config['store_password']);
    }

    public function start(Customer $customer, PaymentGateway $gateway, ?string $reference): string
    {
        $hosted = self::hosted($gateway);
        abort_unless($gateway->is_enabled && !$gateway->is_sandbox && in_array($gateway->name, self::METHODS, true), 403);
        if (!$hosted && (empty($gateway->config['instructions']) || !$reference)) {
            throw ValidationException::withMessages(['reference' => 'Enter the merchant transaction ID.']);
        }
        $quote = FullMonth::quote($customer);
        abort_unless($customer->package && $quote['bill'] > 0, 422);
        $id = (string) Str::ulid();
        try {
            DB::table('merchant_renewals')->insert([
                'id' => $id, 'customer_id' => $customer->id, 'package_id' => $customer->package_id,
                'gateway_id' => $gateway->id, 'method' => $gateway->name, 'bill' => $quote['bill'],
                'reference' => $hosted ? null : strtoupper($reference),
                'status' => $hosted ? 'checkout' : 'pending', 'created_at' => now(), 'updated_at' => now(),
            ]);
        } catch (\Illuminate\Database\UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['reference' => 'This transaction ID has already been submitted.']);
        }
        return $id;
    }

    public function checkout(string $id, Customer $customer, PaymentGateway $gateway, string $email): string
    {
        $order = DB::table('merchant_renewals')->find($id);
        $callback = route('merchant.callback');
        $reply = Http::asForm()->timeout(15)->withoutRedirecting()->post('https://securepay.sslcommerz.com/gwprocess/v4/api.php', [
            'store_id' => $gateway->config['store_id'], 'store_passwd' => $gateway->config['store_password'],
            'tran_id' => $id, 'currency' => 'BDT', 'total_amount' => number_format($order->bill / 100, 2, '.', ''),
            'success_url' => $callback, 'ipn_url' => $callback, 'fail_url' => route('merchant.cancel'),
            'cancel_url' => route('merchant.cancel'), 'shipping_method' => 'NO',
            'product_name' => 'Full Month', 'product_category' => 'Internet', 'product_profile' => 'non-physical-goods',
            'cus_name' => $customer->full_name, 'cus_email' => $email, 'cus_phone' => $customer->phone_primary,
            'cus_add1' => $customer->address ?: 'N/A', 'cus_city' => $customer->district ?: 'N/A', 'cus_country' => 'Bangladesh',
        ]);
        $url = $reply->json('GatewayPageURL');
        if (!$reply->successful() || $reply->json('status') !== 'SUCCESS' || !is_string($url)
            || parse_url($url, PHP_URL_SCHEME) !== 'https' || !str_ends_with((string) parse_url($url, PHP_URL_HOST), '.sslcommerz.com')) {
            throw ValidationException::withMessages(['gateway' => 'Checkout unavailable. Please try again.']);
        }
        return $url;
    }

    public function verify(string $id, string $validation): void
    {
        $order = DB::table('merchant_renewals')->where('method', 'sslcommerz')->find($id);
        abort_unless($order && in_array($order->status, ['checkout', 'paid'], true), 404);
        if ($order->status === 'paid') {
            return;
        }
        $gateway = PaymentGateway::findOrFail($order->gateway_id);
        abort_unless(self::hosted($gateway), 403);
        $response = Http::timeout(15)->withoutRedirecting()->get('https://securepay.sslcommerz.com/validator/api/validationserverAPI.php', [
            'val_id' => $validation, 'store_id' => $gateway->config['store_id'],
            'store_passwd' => $gateway->config['store_password'], 'format' => 'json', 'v' => 1,
        ]);
        $result = $response->json();
        abort_unless($response->successful() && in_array($result['status'] ?? '', ['VALID','VALIDATED'], true)
            && ($result['tran_id'] ?? '') === $id && ($result['currency'] ?? '') === 'BDT'
            && (int) round((float) ($result['amount'] ?? 0) * 100) === (int) $order->bill
            && (string) ($result['risk_level'] ?? '') === '0' && !empty($result['bank_tran_id']), 422);
        $this->complete($id, strtoupper($result['bank_tran_id']));
    }

    public function complete(string $id, ?string $verifiedReference = null): void
    {
        DB::transaction(function () use ($id, $verifiedReference) {
            $order = DB::table('merchant_renewals')->lockForUpdate()->find($id);
            abort_unless($order, 404);
            if ($order->status === 'paid') {
                return;
            }
            abort_unless($order->status === ($verifiedReference ? 'checkout' : 'pending'), 409);
            $customer = Customer::lockForUpdate()->findOrFail($order->customer_id);
            abort_unless(in_array($customer->status, FullMonth::PORTAL_STATUSES, true)
                && $customer->package_id == $order->package_id && FullMonth::quote($customer)['bill'] == $order->bill, 409);
            $reference = $verifiedReference ?? $order->reference;
            $result = FullMonth::renew($customer, $this->billing, $order->method, $reference);
            DB::table('merchant_renewals')->where('id', $id)->update([
                'status' => 'paid', 'reference' => $reference, 'payment_id' => $result['payment']->id,
                'reviewed_by' => $verifiedReference ? null : auth()->id(), 'updated_at' => now(),
            ]);
        });
    }
}
