<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds soft-delete support to tables whose models use SoftDeletes
 * but whose original migrations omitted the deleted_at column.
 */
return new class extends Migration
{
    public function up(): void
    {
        $tables = ['router_sync_logs', 'transactions', 'customer_sessions'];

        foreach ($tables as $table) {
            if (Schema::hasTable($table) && !Schema::hasColumn($table, 'deleted_at')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->softDeletes()->after('updated_at');
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['router_sync_logs', 'transactions', 'customer_sessions'] as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'deleted_at')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->dropColumn('deleted_at');
                });
            }
        }
    }
};
