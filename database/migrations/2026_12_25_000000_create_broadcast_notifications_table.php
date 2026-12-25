<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('broadcast_notifications')) {
            return;
        }

        Schema::create('broadcast_notifications', function (Blueprint $table) {
            $table->id();
            $table->string('category')->default('general');
            $table->string('title');
            $table->text('message');
            $table->string('code')->nullable();
            $table->enum('priority', ['low', 'normal', 'high', 'urgent'])->default('normal');
            $table->enum('display_type', ['popup', 'alert', 'card'])->default('popup');
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->string('target_audience')->default('all');
            $table->timestamp('start_date')->nullable();
            $table->timestamp('end_date')->nullable();
            $table->boolean('dismissible')->default(true);
            $table->boolean('pinned')->default(false);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'priority']);
            $table->index(['start_date', 'end_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('broadcast_notifications');
    }
};