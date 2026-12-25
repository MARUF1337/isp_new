<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('media_links')) {
            return;
        }

        Schema::create('media_links', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['ftp', 'tv'])->default('ftp');
            $table->string('title');
            $table->string('url');
            $table->text('description')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('status')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_links');
    }
};
