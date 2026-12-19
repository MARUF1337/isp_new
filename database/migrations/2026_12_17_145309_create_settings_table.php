<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->json('value')->nullable();
            $table->string('group')->default('general'); // general, billing, mikrotik, appearance, notifications
            $table->string('label')->nullable();
            $table->string('label_bn')->nullable();
            $table->string('type')->default('text'); // text, number, boolean, select, json, textarea
            $table->json('options')->nullable(); // for select type
            $table->text('description')->nullable();
            $table->boolean('is_public')->default(false); // accessible via API
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};