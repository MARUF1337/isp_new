<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $columns = Schema::getColumnListing('users');
        Schema::table('users', function (Blueprint $table) use ($columns) {
            if (! in_array('owner_id', $columns, true)) {
                $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            }
            if (! in_array('phone', $columns, true)) {
                $table->string('phone', 32)->nullable();
            }
            if (! in_array('brand_name', $columns, true)) {
                $table->string('brand_name')->nullable();
            }
            if (! in_array('support_number', $columns, true)) {
                $table->string('support_number', 32)->nullable();
            }
            if (! in_array('custom_id_prefix', $columns, true)) {
                $table->string('custom_id_prefix', 32)->nullable();
            }
            if (! in_array('upazila', $columns, true)) {
                $table->string('upazila')->nullable();
            }
            if (! in_array('balance', $columns, true)) {
                $table->decimal('balance', 15, 2)->default(0);
            }
            if (! in_array('credit_limit', $columns, true)) {
                $table->decimal('credit_limit', 15, 2)->default(0);
            }
            if (! in_array('sms_limit', $columns, true)) {
                $table->unsignedInteger('sms_limit')->nullable();
            }
            if (! in_array('is_active', $columns, true)) {
                $table->boolean('is_active')->default(true);
            }
            if (! in_array('managed_access', $columns, true)) {
                $table->boolean('managed_access')->default(false);
            }
            if (! in_array('sms_alert', $columns, true)) {
                $table->boolean('sms_alert')->default(false);
            }
            if (! in_array('voice_alert', $columns, true)) {
                $table->boolean('voice_alert')->default(false);
            }
            if (! in_array('deleted_at', $columns, true)) {
                $table->softDeletes();
            }
        });
        if (! Schema::hasTable('package_user')) {
            Schema::create('package_user', function (Blueprint $table) {
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('package_id')->constrained()->cascadeOnDelete();
                $table->decimal('sell_price', 12, 2);
                $table->primary(['user_id', 'package_id']);
            });
        }
        if (! Schema::hasTable('user_zone')) {
            Schema::create('user_zone', function (Blueprint $table) {
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('zone_id')->constrained()->cascadeOnDelete();
                $table->primary(['user_id', 'zone_id']);
            });
        }
        if (! Schema::hasTable('user_balance_entries')) {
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
        }
        if (! Schema::hasTable('user_login_logs')) {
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
