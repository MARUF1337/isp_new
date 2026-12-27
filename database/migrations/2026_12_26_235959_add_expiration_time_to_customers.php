<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('customers', 'expiration_time')) {
            return;
        }

        Schema::table('customers', function (Blueprint $table) {
            // Null preserves end-of-day validity for accounts renewed before this migration.
            $table->time('expiration_time')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn('expiration_time');
        });
    }
};
