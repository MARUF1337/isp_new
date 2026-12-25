<?php

use App\Support\SubZoneSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        SubZoneSchema::addZoneMapping();
    }

    public function down(): void
    {
        Schema::table('sub_zones', function (Blueprint $table) {
            $table->dropConstrainedForeignId('zone_id');
        });
    }
};
