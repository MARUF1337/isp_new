<?php

namespace App\Support;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Keeps the "packages" table compatible with the Package Plan screen.
 *
 * Production databases may lack columns added after migration.
 * These are auto-created on-demand by ensuring them before any save.
 */
class PackageSchema
{
    /** Columns that may be missing from a production database. */
    public const PACKAGE_COLUMNS = ['color', 'volume', 'privacy', 'validity_hour', 'otc'];

    protected static bool $checked = false;

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed> Data with missing columns removed.
     */
    public static function onlyExistingColumns(array $data): array
    {
        foreach (self::PACKAGE_COLUMNS as $column) {
            if (array_key_exists($column, $data) && ! Schema::hasColumn('packages', $column)) {
                unset($data[$column]);
            }
        }

        return $data;
    }

    /**
     * @return array{ok: bool, added: array<int, string>, error: string}
     */
    public static function ensurePackageColumns(bool $force = false): array
    {
        if (self::$checked && ! $force) {
            return ['ok' => true, 'added' => [], 'error' => ''];
        }

        self::$checked = true;

        try {
            if (! Schema::hasTable('packages')) {
                return [
                    'ok' => false,
                    'added' => [],
                    'error' => 'The "packages" table is missing. Run: php artisan migrate',
                ];
            }

            $missing = array_values(array_filter(
                self::PACKAGE_COLUMNS,
                fn (string $column): bool => ! Schema::hasColumn('packages', $column),
            ));

            if ($missing !== []) {
                Schema::table('packages', function (Blueprint $table) use ($missing): void {
                    foreach ($missing as $column) {
                        match ($column) {
                            'color' => $table->string('color')->nullable()->after('name'),
                            'volume' => $table->string('volume')->default('Unlimited')->after('validity_unit'),
                            'privacy' => $table->enum('privacy', ['private', 'public'])->default('private')->after('volume'),
                            'validity_hour' => $table->unsignedInteger('validity_hour')->default(0)->after('validity'),
                            'otc' => $table->decimal('otc', 12, 2)->default(0)->after('monthly_price'),
                        };
                    }
                });
            }

            return ['ok' => true, 'added' => $missing, 'error' => ''];
        } catch (Throwable $e) {
            return ['ok' => false, 'added' => [], 'error' => $e->getMessage()];
        }
    }

    public static function forgetGuard(): void
    {
        self::$checked = false;
    }
}