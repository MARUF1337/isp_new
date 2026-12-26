<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('customers', 'is_vip')) {
            Schema::table('customers', fn (Blueprint $table) => $table->boolean('is_vip')->default(false));
        }
        if (!Schema::hasColumn('customers', 'pop_user_id')) {
            Schema::table('customers', fn (Blueprint $table) => $table->unsignedBigInteger('pop_user_id')->nullable()->index());
        }
        if (!Schema::hasColumn('payments', 'pop_debit')) {
            Schema::table('payments', fn (Blueprint $table) => $table->decimal('pop_debit', 12, 2)->nullable());
        }
        if (Schema::hasTable('report_events')) {
            return;
        }
        Schema::create('report_events', function (Blueprint $table) {
            $table->id();
            $table->string('kind');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('ip')->nullable();
            $table->text('description');
            $table->timestamp('created_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_events');
        Schema::table('payments', fn (Blueprint $table) => $table->dropColumn('pop_debit'));
        Schema::table('customers', function (Blueprint $table) {
            $table->dropIndex(['pop_user_id']);
            $table->dropColumn(['is_vip','pop_user_id']);
        });
    }
};
