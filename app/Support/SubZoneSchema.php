<?php

namespace App\Support;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SubZoneSchema
{
    /** Older hosting installs may receive the new form before the migrations run. */
    public static function ensureReady(): void
    {
        $columns = array_column(Schema::getColumns('sub_zones'), null, 'name');
        if (isset($columns['zone_id']) && ($columns['branch_id']['nullable'] ?? true)) {
            $linked = array_column(Schema::getForeignKeys('sub_zones'), 'columns');
            if (in_array(['zone_id'], $linked, true) && (! isset($columns['branch_id']) || in_array(['branch_id'], $linked, true))) {
                return;
            }
        }

        Cache::lock('upgrade-sub-zone-mapping', 120)->block(15, function (): void {
            self::addZoneMapping();
            self::makeBranchOptional();
        });
    }

    public static function addZoneMapping(): void
    {
        if (! Schema::hasColumn('sub_zones', 'zone_id')) {
            Schema::table('sub_zones', function (Blueprint $table): void {
                $table->foreignId('zone_id')->nullable()->after('id')->constrained()->nullOnDelete();
            });
        } elseif (! in_array(['zone_id'], array_column(Schema::getForeignKeys('sub_zones'), 'columns'), true)) {
            Schema::table('sub_zones', function (Blueprint $table): void {
                $table->foreign('zone_id')->references('id')->on('zones')->nullOnDelete();
            });
        }

        if (Schema::hasColumn('sub_zones', 'branch_id')) {
            DB::table('sub_zones')->whereNull('zone_id')->whereNotNull('branch_id')->update([
                'zone_id' => DB::table('branches')->select('zone_id')->whereColumn('branches.id', 'sub_zones.branch_id'),
            ]);
        }
    }

    public static function makeBranchOptional(): void
    {
        $branch = collect(Schema::getColumns('sub_zones'))->firstWhere('name', 'branch_id');
        if (! $branch) {
            return;
        }

        $foreignKey = collect(Schema::getForeignKeys('sub_zones'))->firstWhere('columns', ['branch_id']);
        if ($branch['nullable'] && ($foreignKey['on_delete'] ?? '') === 'set null') {
            return;
        }

        Schema::table('sub_zones', function (Blueprint $table) use ($branch, $foreignKey): void {
            if ($foreignKey) {
                $table->dropForeign($foreignKey['name'] ?? ['branch_id']);
            }
            if (! $branch['nullable']) {
                $table->foreignId('branch_id')->nullable()->change();
            }
            $table->foreign('branch_id')->references('id')->on('branches')->nullOnDelete();
        });
    }
}
