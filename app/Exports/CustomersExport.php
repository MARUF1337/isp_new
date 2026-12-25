<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Illuminate\Http\Request;

class CustomersExport extends StringValueBinder implements \Maatwebsite\Excel\Concerns\WithCustomValueBinder, FromCollection, WithHeadings, WithMapping
{
    private string $today;

    public function __construct(protected Request $request)
    {
        $this->today = \App\Models\Package::calendarNow()->toDateString();
    }

    public function collection()
    {
        return \App\Support\BillingAccounts::page($this->request)->getCollection();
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
        $row = [
            $customer->customer_id,
            $customer->full_name,
            $customer->pppoe_username,
            $customer->phone_primary,
            $customer->email,
            $customer->address,
            $customer->router->name ?? '',
            $customer->package->name ?? '',
            $customer->zone->name ?? '',
            \App\Support\BillingAccounts::displayStatus($customer, $this->today),
            $customer->monthly_bill,
            $customer->previous_due,
            $customer->status === 'pending_activation' ? '' : $customer->expiration_date?->format('Y-m-d'),
            $customer->registration_date?->format('Y-m-d'),
        ];

        if ($this->request->format === 'csv') {
            foreach ($row as &$value) {
                if (is_string($value) && preg_match('/^\s*[=+@-]/', $value)) {
                    $value = "'".$value;
                }
            }
        }
        return $row;
    }
}
