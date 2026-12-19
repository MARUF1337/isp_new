<?php

namespace Database\Seeders;

use App\Models\PaymentGateway;
use App\Models\Setting;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Roles
        foreach (['super-admin', 'admin', 'manager', 'reseller', 'support'] as $role) {
            Role::findOrCreate($role);
        }

        // Settings
        Setting::set('company.name', 'MINJU ISP', 'general');
        Setting::set('company.phone', '', 'general');
        Setting::set('company.address', '', 'general');
        Setting::set('app.timezone', 'Asia/Dhaka', 'general');
        Setting::set('app.currency', 'BDT', 'general');
        Setting::set('app.language', 'en', 'general');

        // Billing
        Setting::set('billing.type', 'prepaid', 'billing');
        Setting::set('billing.grace_period_days', 3, 'billing');
        Setting::set('billing.monthly_target', 0, 'billing');
        Setting::set('billing.renewal_basis', 'from_expiry', 'billing'); // from_expiry | from_payment | fixed_cycle
        Setting::set('billing.invoice_prefix', 'INV', 'billing');
        Setting::set('billing.vat_percentage', 0, 'billing');

        // MikroTik
        Setting::set('mikrotik.default_api_port', 8728, 'mikrotik');
        Setting::set('mikrotik.default_api_ssl_port', 8729, 'mikrotik');
        Setting::set('mikrotik.connection_timeout', 10, 'mikrotik');
        Setting::set('mikrotik.allow_custom_ports', true, 'mikrotik');

        // Payment gateways (disabled by default)
        $gateways = [
            ['name' => 'bkash', 'display_name' => 'bKash'],
            ['name' => 'nagad', 'display_name' => 'Nagad'],
            ['name' => 'rocket', 'display_name' => 'Rocket'],
            ['name' => 'aamarpay', 'display_name' => 'aamarPay'],
            ['name' => 'shurjopay', 'display_name' => 'shurjoPay'],
            ['name' => 'sslcommerz', 'display_name' => 'SSLCommerz'],
        ];

        foreach ($gateways as $i => $gateway) {
            PaymentGateway::updateOrCreate(
                ['name' => $gateway['name']],
                [
                    'display_name' => $gateway['display_name'],
                    'is_enabled' => false,
                    'is_sandbox' => true,
                    'sort_order' => $i,
                ]
            );
        }

        // Dashboard widgets (all enabled)
        Setting::set('dashboard.widgets', [
            'customers' => true, 'billing' => true, 'network' => true, 'charts' => true,
        ], 'appearance');
    }
}