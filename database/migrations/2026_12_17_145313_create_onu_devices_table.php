<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('onu_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('olt_id')->constrained('olt_devices')->cascadeOnDelete();
            $table->string('serial_number')->unique();
            $table->string('pon_port');
            $table->string('onu_id'); // ONU ID on the PON port
            $table->string('model')->nullable();
            $table->string('firmware_version')->nullable();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('ip_address')->nullable();
            $table->string('mac_address')->nullable();
            $table->decimal('rx_power', 6, 2)->nullable(); // dBm
            $table->decimal('tx_power', 6, 2)->nullable(); // dBm
            $table->unsignedInteger('distance')->nullable(); // meters
            $table->boolean('is_online')->default(false);
            $table->timestamp('last_online_at')->nullable();
            $table->json('status_data')->nullable(); // Full status from OLT
            $table->timestamps();
            $table->softDeletes();
            
            $table->index(['olt_id', 'pon_port', 'onu_id']);
            $table->index(['customer_id']);
            $table->index(['is_online']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('onu_devices');
    }
};