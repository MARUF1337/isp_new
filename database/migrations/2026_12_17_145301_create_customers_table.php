<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('customer_id')->unique(); // Auto-generated like CUST-00001
            $table->string('full_name');
            $table->string('full_name_bn')->nullable();
            $table->string('pppoe_username')->unique()->nullable();
            $table->string('pppoe_password')->nullable();
            $table->string('portal_password')->nullable(); // hashed
            $table->string('phone_primary')->index();
            $table->string('phone_secondary')->nullable();
            $table->string('email')->nullable();
            $table->string('photo_path')->nullable();
            $table->text('address')->nullable();
            $table->string('district')->nullable();
            $table->string('upazila')->nullable();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('zone_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('sub_zone_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('reseller_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('router_id')->constrained()->cascadeOnDelete();
            $table->foreignId('package_id')->constrained()->cascadeOnDelete();
            $table->enum('connection_type', ['pppoe', 'hotspot']);
            $table->date('registration_date');
            $table->date('activation_date')->nullable();
            $table->date('expiration_date')->index();
            $table->date('billing_date')->nullable();
            $table->decimal('monthly_bill', 12, 2)->default(0);
            $table->decimal('installation_charge', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('previous_due', 12, 2)->default(0);
            $table->decimal('advance_balance', 12, 2)->default(0);
            $table->string('mac_address')->nullable();
            $table->string('static_ip')->nullable();
            $table->string('onu_serial')->nullable();
            $table->foreignId('olt_id')->nullable()->constrained('olt_devices')->nullOnDelete();
            $table->string('pon_port')->nullable();
            $table->string('gps_latitude')->nullable();
            $table->string('gps_longitude')->nullable();
            $table->json('documents')->nullable(); // ID docs, etc.
            $table->text('notes')->nullable();
            $table->enum('status', ['active', 'online', 'offline', 'expired', 'suspended', 'disabled', 'left', 'pending_activation'])->default('pending_activation');
            $table->enum('provisioning_status', ['pending', 'provisioned', 'failed', 'queued'])->default('pending');
            $table->timestamp('last_online_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            $table->index(['status', 'router_id']);
            $table->index(['expiration_date', 'status']);
            $table->index(['reseller_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};