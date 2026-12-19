<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('router_id')->constrained()->cascadeOnDelete();
            $table->string('session_id')->nullable(); // MikroTik session ID
            $table->string('ip_address')->nullable();
            $table->string('mac_address')->nullable();
            $table->string('caller_id')->nullable(); // for PPPoE
            $table->unsignedBigInteger('uptime_seconds')->default(0);
            $table->unsignedBigInteger('bytes_in')->default(0);
            $table->unsignedBigInteger('bytes_out')->default(0);
            $table->unsignedBigInteger('packets_in')->default(0);
            $table->unsignedBigInteger('packets_out')->default(0);
            $table->timestamp('connected_at');
            $table->timestamp('disconnected_at')->nullable();
            $table->enum('status', ['active', 'disconnected', 'timeout', 'terminated'])->default('active');
            $table->timestamps();
            
            $table->index(['customer_id', 'status']);
            $table->index(['router_id', 'status']);
            $table->index(['connected_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_sessions');
    }
};