<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('phone', 32)->nullable();
            $table->string('brand_name')->nullable();
            $table->string('support_number', 32)->nullable();
            $table->string('custom_id_prefix', 32)->nullable();
            $table->string('upazila')->nullable();
            $table->decimal('balance', 15, 2)->default(0);
            $table->decimal('credit_limit', 15, 2)->default(0);
            $table->unsignedInteger('sms_limit')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('managed_access')->default(false);
            $table->boolean('sms_alert')->default(false);
            $table->boolean('voice_alert')->default(false);
            $table->softDeletes();
        });
        Schema::create('package_user', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('package_id')->constrained()->cascadeOnDelete();
            $table->decimal('sell_price', 12, 2);
            $table->primary(['user_id', 'package_id']);
        });
        Schema::create('user_zone', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('zone_id')->constrained()->cascadeOnDelete();
            $table->primary(['user_id', 'zone_id']);
        });
        Schema::create('user_balance_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('actor_id')->constrained('users');
            $table->uuid('reference')->unique();
            $table->string('action', 8);
            $table->string('method', 32);
            $table->decimal('amount', 15, 2);
            $table->decimal('balance_after', 15, 2);
            $table->string('remarks', 500);
            $table->timestamp('created_at');
            $table->index(['user_id', 'created_at']);
        });
        Schema::create('user_login_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('actor_id')->nullable()->constrained('users');
            $table->ipAddress('ip')->nullable();
            $table->string('browser', 32);
            $table->string('os', 32);
            $table->string('method', 32);
            $table->timestamp('created_at');
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_login_logs');
        Schema::dropIfExists('user_balance_entries');
        Schema::dropIfExists('user_zone');
        Schema::dropIfExists('package_user');
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('owner_id');
            $table->dropColumn(['phone', 'brand_name', 'support_number', 'custom_id_prefix', 'upazila', 'balance', 'credit_limit', 'sms_limit', 'is_active', 'managed_access', 'sms_alert', 'voice_alert', 'deleted_at']);
        });
    }
};
