<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_gateways', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // bkash, nagad, rocket, aamarpay, shurjopay, sslcommerz
            $table->string('display_name');
            $table->string('display_name_bn')->nullable();
            $table->json('config')->nullable(); // merchant_id, api_key, secret, etc.
            $table->decimal('gateway_charge_percentage', 5, 2)->default(0);
            $table->decimal('gateway_charge_fixed', 10, 2)->default(0);
            $table->boolean('is_sandbox')->default(true);
            $table->boolean('is_enabled')->default(false);
            $table->boolean('auto_renew')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_gateways');
    }
};