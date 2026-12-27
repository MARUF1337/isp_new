<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('invoices', 'service_expires_at')) {
            return;
        }

        Schema::table('invoices', fn (Blueprint $table) => $table->dateTime('service_expires_at')->nullable());
    }

    public function down(): void
    {
        Schema::table('invoices', fn (Blueprint $table) => $table->dropColumn('service_expires_at'));
    }
};
