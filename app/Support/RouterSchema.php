<?php

namespace App\Support;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Keeps the "routers" table compatible with the Server Mikrotik screen.
 *
 * Hosting databases are not always migrated before the UI is used, which makes
 * "insert into `routers` (name, host, dns_name, ...)" fail with an unknown-column
 * error. The nullable server columns are therefore created on demand.
 */
class RouterSchema
{
    /** Columns the Mikrotik server form needs, beyond the original table. */
    public const SERVER_COLUMNS = ['dns_name', 'winbox_port', 'web_port'];

    protected static bool $checked = false;

    /**
     * @return array{ok: bool, added: array<int, string>, error: string}
     */
    public static function ensureServerColumns(bool $force = false): array
    {
        if (self::$checked && ! $force) {
            return ['ok' => true, 'added' => [], 'error' => ''];
        }

        self::$checked = true;

        try {
            if (! Schema::hasTable('routers')) {
                return [
                    'ok' => false,
                    'added' => [],
                    'error' => 'The "routers" table is missing. Run: php artisan migrate',
                ];
            }

            $missing = array_values(array_filter(
                self::SERVER_COLUMNS,
                fn (string $column): bool => ! Schema::hasColumn('routers', $column),
            ));

            if ($missing !== []) {
                Schema::table('routers', function (Blueprint $table) use ($missing): void {
                    if (in_array('dns_name', $missing, true)) {
                        $table->string('dns_name')->nullable();
                    }
                    if (in_array('winbox_port', $missing, true)) {
                        $table->unsignedInteger('winbox_port')->nullable();
                    }
                    if (in_array('web_port', $missing, true)) {
                        $table->unsignedInteger('web_port')->nullable();
                    }
                });
            }

            return ['ok' => true, 'added' => $missing, 'error' => ''];
        } catch (Throwable $e) {
            return ['ok' => false, 'added' => [], 'error' => $e->getMessage()];
        }
    }

    /**
     * Drops keys that the installed database cannot store yet, so a save never
     * dies on a raw SQL error while the schema is still being prepared.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function onlyExistingColumns(array $data): array
    {
        foreach (self::SERVER_COLUMNS as $column) {
            if (array_key_exists($column, $data) && ! Schema::hasColumn('routers', $column)) {
                unset($data[$column]);
            }
        }

        return $data;
    }

    /** Clears the per-request guard (used by tests that change the schema). */
    public static function forgetGuard(): void
    {
        self::$checked = false;
    }
}
