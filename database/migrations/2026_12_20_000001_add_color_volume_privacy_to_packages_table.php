<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->string('color')->nullable()->after('name');
            $table->string('volume')->default('Unlimited')->after('validity_unit');
            $table->enum('privacy', ['private', 'public'])->default('private')->after('volume');
        });
    }

    public function down(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->dropColumn(['color', 'volume', 'privacy']);
        });
    }
};
