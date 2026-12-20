<?php

namespace App\Imports;

use App\Models\SubZone;
use App\Models\Zone;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class SubZonesImport implements ToModel, WithHeadingRow
{
    public function model(array $row)
    {
        $name = $row['name'] ?? $row[0] ?? null;
        if (!$name) return null;

        $existing = SubZone::where('name', $name)->first();
        if ($existing) return null;

        $zoneName = $row['zone'] ?? null;
        $zoneId = null;
        if ($zoneName) {
            $zone = Zone::where('name', $zoneName)->first();
            $zoneId = $zone?->id;
        }

        return new SubZone([
            'zone_id' => $zoneId,
            'name' => $name,
            'name_bn' => $row['bengali_name'] ?? $row['name_bn'] ?? null,
            'description' => $row['description'] ?? null,
            'is_active' => true,
        ]);
    }
}
