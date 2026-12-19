<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('routers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('identity')->nullable();
            $table->string('host'); // IP or hostname
            $table->enum('protocol', ['api', 'api-ssl'])->default('api');
            $table->unsignedInteger('port')->default(8728);
            $table->string('username');
            $table->string('password_encrypted'); // encrypted
            $table->string('routeros_version')->nullable();
            $table->string('board_name')->nullable();
            $table->foreignId('zone_id')->nullable()->constrained()->nullOnDelete();
            $table->string('location')->nullable();
            $table->text('description')->nullable();
            $table->unsignedInteger('connection_timeout')->default(10);
            $table->boolean('is_enabled')->default(true);
            $table->boolean('is_online')->default(false);
            $table->timestamp('last_connected_at')->nullable();
            $table->timestamp('last_sync_at')->nullable();
            $table->json('system_info')->nullable(); // CPU, memory, uptime, etc.
            $table->json('interfaces')->nullable();
            $table->json('ip_addresses')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('routers');
    }
};