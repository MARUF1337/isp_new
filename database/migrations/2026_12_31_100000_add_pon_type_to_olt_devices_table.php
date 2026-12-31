<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('olt_devices', function (Blueprint $table) {
            if (! Schema::hasColumn('olt_devices', 'pon_type')) $table->string('pon_type', 10)->default('gpon')->after('connection_protocol');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('olt_devices', 'pon_type')) {
            Schema::table('olt_devices', fn (Blueprint $table) => $table->dropColumn('pon_type'));
        }
    }
};
