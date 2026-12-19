<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('name_bn')->nullable();
            $table->foreignId('router_id')->constrained()->cascadeOnDelete();
            // router_profile_id is stored as integer; FK constraint added later after router_profiles exists
            $table->unsignedBigInteger('router_profile_id');
            $table->foreign('router_profile_id', 'packages_router_profile_id_foreign')->references('id')->on('router_profiles')->onDelete('cascade');
            $table->enum('connection_type', ['pppoe', 'hotspot']);
            $table->unsignedInteger('download_speed'); // in Kbps
            $table->unsignedInteger('upload_speed'); // in Kbps
            $table->decimal('monthly_price', 12, 2);
            $table->decimal('reseller_price', 12, 2)->nullable();
            $table->decimal('installation_charge', 12, 2)->default(0);
            $table->unsignedInteger('validity')->default(30);
            $table->enum('validity_unit', ['days', 'months'])->default('days');
            $table->decimal('discount_percentage', 5, 2)->default(0);
            $table->decimal('vat_percentage', 5, 2)->default(0);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('show_in_portal')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
            
            $table->index(['router_id', 'connection_type']);
            $table->index(['is_active', 'show_in_portal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('packages');
    }
};