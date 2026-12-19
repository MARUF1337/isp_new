<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('router_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('router_id')->constrained()->cascadeOnDelete();
            $table->string('name'); // Profile name on MikroTik
            $table->enum('type', ['pppoe', 'hotspot', 'ppp', 'queue']);
            $table->json('attributes')->nullable(); // All profile attributes from MikroTik
            $table->boolean('is_managed')->default(false); // If managed by our system
            $table->timestamps();
            $table->softDeletes();
            
            $table->unique(['router_id', 'name', 'type']);
            $table->index(['router_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('router_profiles');
    }
};