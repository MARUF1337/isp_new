<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            if (! Schema::hasColumn('customers', 'suspended_at')) {
                $table->dateTime('suspended_at')->nullable();
            }
            if (! Schema::hasColumn('customers', 'status_before_suspension')) {
                $table->string('status_before_suspension', 30)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('customers', fn (Blueprint $table) => $table->dropColumn(['suspended_at', 'status_before_suspension']));
    }
};
