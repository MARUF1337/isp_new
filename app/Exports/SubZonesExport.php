<?php

namespace App\Exports;

use App\Models\SubZone;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class SubZonesExport implements FromCollection, WithHeadings, WithMapping
{
    public function collection()
    {
        return SubZone::with('zone')->orderBy('name')->get();
    }

    public function headings(): array
    {
        return ['ID', 'Name', 'Bengali Name', 'Zone', 'Description', 'Status'];
    }

    public function map($subZone): array
    {
        return [
            $subZone->id,
            $subZone->name,
            $subZone->name_bn ?? '',
            $subZone->zone->name ?? '',
            $subZone->description ?? '',
            $subZone->is_active ? 'Active' : 'Inactive',
        ];
    }
}
