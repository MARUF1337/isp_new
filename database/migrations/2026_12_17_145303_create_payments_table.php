<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('payment_number')->unique(); // e.g., PAY-2026-00001
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('payment_type', ['renewal', 'recharge', 'installation', 'advance', 'due', 'partial', 'full', 'refund', 'adjustment']);
            $table->enum('payment_method', ['cash', 'bank_transfer', 'mobile_banking', 'cheque', 'bkash', 'nagad', 'rocket', 'aamarpay', 'shurjopay', 'sslcommerz', 'other']);
            $table->decimal('amount', 12, 2);
            $table->decimal('gateway_charge', 12, 2)->default(0);
            $table->decimal('net_amount', 12, 2);
            $table->string('transaction_reference')->nullable();
            $table->string('gateway_transaction_id')->nullable();
            $table->foreignId('collected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reseller_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('reseller_commission', 12, 2)->default(0);
            $table->enum('status', ['pending', 'completed', 'failed', 'reversed', 'refunded'])->default('completed');
            $table->date('payment_date');
            $table->text('notes')->nullable();
            $table->json('gateway_response')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            $table->index(['customer_id', 'payment_date']);
            $table->index(['invoice_id']);
            $table->index(['status', 'payment_date']);
            $table->index(['collected_by', 'payment_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};