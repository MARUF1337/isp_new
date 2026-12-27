<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('olt_devices')) {
            return;
        }

        Schema::table('olt_devices', function (Blueprint $table) {
            if (! Schema::hasColumn('olt_devices', 'connection_protocol')) $table->string('connection_protocol', 10)->default('snmp')->after('host');
            if (! Schema::hasColumn('olt_devices', 'web_protocol')) $table->string('web_protocol', 5)->default('http')->after('snmp_version');
            if (! Schema::hasColumn('olt_devices', 'web_port')) $table->unsignedInteger('web_port')->default(80)->after('web_protocol');
            if (! Schema::hasColumn('olt_devices', 'telnet_port')) $table->unsignedInteger('telnet_port')->default(23)->after('web_port');
            if (! Schema::hasColumn('olt_devices', 'web_username')) $table->string('web_username')->nullable()->after('web_port');
            if (! Schema::hasColumn('olt_devices', 'web_password')) $table->text('web_password')->nullable()->after('web_username');
            if (! Schema::hasColumn('olt_devices', 'telnet_username')) $table->string('telnet_username')->nullable()->after('telnet_port');
            if (! Schema::hasColumn('olt_devices', 'telnet_password')) $table->text('telnet_password')->nullable()->after('telnet_username');
            if (! Schema::hasColumn('olt_devices', 'snmp_username')) $table->string('snmp_username')->nullable()->after('snmp_version');
            if (! Schema::hasColumn('olt_devices', 'snmp_security_level')) $table->string('snmp_security_level', 20)->nullable()->after('snmp_username');
            if (! Schema::hasColumn('olt_devices', 'snmp_auth_protocol')) $table->string('snmp_auth_protocol', 20)->nullable()->after('snmp_security_level');
            if (! Schema::hasColumn('olt_devices', 'snmp_auth_password')) $table->text('snmp_auth_password')->nullable()->after('snmp_auth_protocol');
            if (! Schema::hasColumn('olt_devices', 'snmp_privacy_protocol')) $table->string('snmp_privacy_protocol', 20)->nullable()->after('snmp_auth_password');
            if (! Schema::hasColumn('olt_devices', 'snmp_privacy_password')) $table->text('snmp_privacy_password')->nullable()->after('snmp_privacy_protocol');
        });
    }

    public function down(): void
    {
        // Keep repaired columns on rollback because the earlier migrations may own them.
    }
};
