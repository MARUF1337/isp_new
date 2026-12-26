<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('client_events')) {
            return;
        }

        Schema::create('client_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 16);
            $table->string('policy', 32);
            $table->string('actor')->nullable();
            $table->ipAddress('ip')->nullable();
            $table->text('message');
            $table->string('mac')->nullable();
            $table->timestamp('created_at');
            $table->index(['customer_id', 'kind', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_events');
    }
};
