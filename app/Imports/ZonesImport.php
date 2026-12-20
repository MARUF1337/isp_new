<?php

namespace App\Imports;

use App\Models\Zone;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class ZonesImport implements ToModel, WithHeadingRow
{
    public function model(array $row)
    {
        $name = $row['name'] ?? $row[0] ?? null;
        if (!$name) return null;

        $existing = Zone::where('name', $name)->first();
        if ($existing) return null;

        return new Zone([
            'name' => $name,
            'name_bn' => $row['bengali_name'] ?? $row['name_bn'] ?? null,
            'description' => $row['description'] ?? null,
            'is_active' => true,
        ]);
    }
}
