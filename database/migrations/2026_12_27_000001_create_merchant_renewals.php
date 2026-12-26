<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('merchant_renewals', function (Blueprint $table) {
            $table->string('id', 26)->primary();
            $table->foreignId('customer_id')->constrained();
            $table->foreignId('package_id')->constrained();
            $table->foreignId('gateway_id')->constrained('payment_gateways');
            $table->string('method', 24);
            $table->string('reference', 100)->nullable();
            $table->unique(['method', 'reference']);
            $table->unsignedBigInteger('bill');
            $table->string('status')->default('pending');
            $table->foreignId('payment_id')->nullable()->constrained();
            $table->foreignId('reviewed_by')->nullable()->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('merchant_renewals');
    }
};
