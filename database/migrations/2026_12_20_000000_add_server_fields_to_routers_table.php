<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('routers', function (Blueprint $table) {
            if (! Schema::hasColumn('routers', 'dns_name')) {
                $table->string('dns_name')->nullable()->after('host'); // Hotspot DNS name
            }
            if (! Schema::hasColumn('routers', 'winbox_port')) {
                $table->unsignedInteger('winbox_port')->nullable()->after('port');
            }
            if (! Schema::hasColumn('routers', 'web_port')) {
                $table->unsignedInteger('web_port')->nullable()->after('winbox_port');
            }
        });
    }

    public function down(): void
    {
        Schema::table('routers', function (Blueprint $table) {
            $drop = array_values(array_filter(
                ['dns_name', 'winbox_port', 'web_port'],
                fn (string $column): bool => Schema::hasColumn('routers', $column),
            ));

            if ($drop !== []) {
                $table->dropColumn($drop);
            }
        });
    }
};
