<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('olt_devices', function (Blueprint $table) {
            $table->string('connection_protocol', 10)->default('snmp')->after('host');
            $table->string('web_username')->nullable()->after('web_port');
            $table->text('web_password')->nullable()->after('web_username');
            $table->string('telnet_username')->nullable()->after('telnet_port');
            $table->text('telnet_password')->nullable()->after('telnet_username');
            $table->string('snmp_username')->nullable()->after('snmp_version');
            $table->string('snmp_security_level', 20)->nullable()->after('snmp_username');
            $table->string('snmp_auth_protocol', 20)->nullable()->after('snmp_security_level');
            $table->text('snmp_auth_password')->nullable()->after('snmp_auth_protocol');
            $table->string('snmp_privacy_protocol', 20)->nullable()->after('snmp_auth_password');
            $table->text('snmp_privacy_password')->nullable()->after('snmp_privacy_protocol');
        });
    }

    public function down(): void
    {
        Schema::table('olt_devices', function (Blueprint $table) {
            $table->dropColumn([
                'connection_protocol',
                'web_username', 'web_password',
                'telnet_username', 'telnet_password',
                'snmp_username', 'snmp_security_level', 'snmp_auth_protocol',
                'snmp_auth_password', 'snmp_privacy_protocol', 'snmp_privacy_password',
            ]);
        });
    }
};
