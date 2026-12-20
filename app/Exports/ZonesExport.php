<?php

namespace App\Exports;

use App\Models\Zone;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class ZonesExport implements FromCollection, WithHeadings, WithMapping
{
    public function collection()
    {
        return Zone::orderBy('name')->get();
    }

    public function headings(): array
    {
        return ['ID', 'Name', 'Bengali Name', 'Description', 'Status'];
    }

    public function map($zone): array
    {
        return [
            $zone->id,
            $zone->name,
            $zone->name_bn ?? '',
            $zone->description ?? '',
            $zone->is_active ? 'Active' : 'Inactive',
        ];
    }
}
