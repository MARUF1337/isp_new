<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('olt_devices', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('host'); // IP or hostname
            $table->unsignedInteger('snmp_port')->default(161);
            $table->string('snmp_community')->default('public');
            $table->string('snmp_version')->default('2c');
            $table->string('brand')->nullable(); // Huawei, ZTE, VSOL, etc.
            $table->string('model')->nullable();
            $table->string('firmware_version')->nullable();
            $table->foreignId('zone_id')->nullable()->constrained()->nullOnDelete();
            $table->string('location')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_enabled')->default(true);
            $table->boolean('is_online')->default(false);
            $table->timestamp('last_connected_at')->nullable();
            $table->json('ports')->nullable(); // PON port info
            $table->timestamps();
            $table->softDeletes();
            
            $table->index(['zone_id', 'is_enabled']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('olt_devices');
    }
};