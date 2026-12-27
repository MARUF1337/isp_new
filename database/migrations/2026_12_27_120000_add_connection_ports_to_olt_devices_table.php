<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('olt_devices', function (Blueprint $table) {
            if (! Schema::hasColumn('olt_devices', 'web_protocol')) {
                $table->string('web_protocol', 5)->default('http')->after('snmp_version');
            }
            if (! Schema::hasColumn('olt_devices', 'web_port')) {
                $table->unsignedInteger('web_port')->default(80)->after('web_protocol');
            }
            if (! Schema::hasColumn('olt_devices', 'telnet_port')) {
                $table->unsignedInteger('telnet_port')->default(23)->after('web_port');
            }
        });
    }

    public function down(): void
    {
        $columns = array_values(array_filter(
            ['web_protocol', 'web_port', 'telnet_port'],
            fn (string $column): bool => Schema::hasColumn('olt_devices', $column),
        ));

        if ($columns !== []) {
            Schema::table('olt_devices', fn (Blueprint $table) => $table->dropColumn($columns));
        }
    }
};
