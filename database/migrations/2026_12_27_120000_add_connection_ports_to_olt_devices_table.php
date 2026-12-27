<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('olt_devices', function (Blueprint $table) {
            $table->string('web_protocol', 5)->default('http')->after('snmp_version');
            $table->unsignedInteger('web_port')->default(80)->after('web_protocol');
            $table->unsignedInteger('telnet_port')->default(23)->after('web_port');
        });
    }

    public function down(): void
    {
        Schema::table('olt_devices', function (Blueprint $table) {
            $table->dropColumn(['web_protocol', 'web_port', 'telnet_port']);
        });
    }
};
