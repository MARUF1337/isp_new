<?php

namespace App\Imports;

use App\Models\Customer;
use App\Models\Package;
use App\Models\Router;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithValidation;

class CustomersImport implements ToCollection
{
    public function collection(Collection $rows)
    {
        // Skip header row
        $rows->skip(1)->each(function ($row) {
            $router = Router::where('name', $row[6] ?? '')->first()
                ?? Router::find($row[6] ?? 0);
            $package = Package::where('name', $row[7] ?? '')->first()
                ?? Package::find($row[7] ?? 0);

            if (!$router || !$package) {
                return; // skip invalid rows, keep import atomic per-row
            }

            Customer::updateOrCreate(
                ['pppoe_username' => $row[2] ?? ''],
                [
                    'customer_id' => $row[0] ?: 'CUST-IMP-' . uniqid(),
                    'full_name' => $row[1] ?? 'Unknown',
                    'phone_primary' => $row[3] ?? '',
                    'email' => $row[4] ?? null,
                    'address' => $row[5] ?? null,
                    'router_id' => $router->id,
                    'package_id' => $package->id,
                    'connection_type' => $package->connection_type,
                    'monthly_bill' => $row[10] ?? $package->monthly_price,
                    'previous_due' => $row[11] ?? 0,
                    'expiration_date' => $row[12] ?? now()->toDateString(),
                    'registration_date' => $row[13] ?? now()->toDateString(),
                    'status' => 'pending_activation',
                    'provisioning_status' => 'pending',
                ]
            );
        });
    }
}