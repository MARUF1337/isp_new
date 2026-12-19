<?php

namespace App\Exports;

use App\Models\Customer;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Illuminate\Http\Request;

class CustomersExport implements FromQuery, WithHeadings, WithMapping
{
    public function __construct(protected Request $request) {}

    public function query()
    {
        return Customer::query()
            ->with(['router', 'package', 'zone'])
            ->when($this->request->get('router_id'), fn ($q, $v) => $q->where('router_id', $v))
            ->when($this->request->get('package_id'), fn ($q, $v) => $q->where('package_id', $v))
            ->when($this->request->get('zone_id'), fn ($q, $v) => $q->where('zone_id', $v))
            ->when($this->request->get('status'), fn ($q, $v) => $q->where('status', $v))
            ->orderBy('id');
    }

    public function headings(): array
    {
        return [
            'Customer ID', 'Name', 'PPPoE Username', 'Phone', 'Email', 'Address',
            'Router', 'Package', 'Zone', 'Status', 'Monthly Bill', 'Due',
            'Expiration Date', 'Registration Date',
        ];
    }

    public function map($customer): array
    {
        return [
            $customer->customer_id,
            $customer->full_name,
            $customer->pppoe_username,
            $customer->phone_primary,
            $customer->email,
            $customer->address,
            $customer->router->name ?? '',
            $customer->package->name ?? '',
            $customer->zone->name ?? '',
            $customer->status,
            $customer->monthly_bill,
            $customer->previous_due,
            $customer->expiration_date?->format('Y-m-d'),
            $customer->registration_date?->format('Y-m-d'),
        ];
    }
}