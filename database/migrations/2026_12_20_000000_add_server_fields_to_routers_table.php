<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('routers', function (Blueprint $table) {
            $table->string('dns_name')->nullable()->after('host');      // Hotspot DNS name
            $table->unsignedInteger('winbox_port')->nullable()->after('port');
            $table->unsignedInteger('web_port')->nullable()->after('winbox_port');
        });
    }

    public function down(): void
    {
        Schema::table('routers', function (Blueprint $table) {
            $table->dropColumn(['dns_name', 'winbox_port', 'web_port']);
        });
    }
};
