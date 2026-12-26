<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasIndex('customers', 'customers_pppoe_username_index')) {
            Schema::table('customers', fn (Blueprint $table) => $table->index('pppoe_username'));
        }
        if (Schema::hasIndex('customers', 'customers_pppoe_username_unique', 'unique')) {
            Schema::table('customers', fn (Blueprint $table) => $table->dropUnique(['pppoe_username']));
        }
    }

    public function down(): void
    {
        // Recreate uniqueness first so a conflict never requires deleting customer records.
        Schema::table('customers', function (Blueprint $table) {
            $table->unique('pppoe_username');
            $table->dropIndex(['pppoe_username']);
        });
    }
};
