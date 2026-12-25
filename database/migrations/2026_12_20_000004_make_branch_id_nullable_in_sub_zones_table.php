<?php

use App\Support\SubZoneSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        SubZoneSchema::makeBranchOptional();
    }

    public function down(): void
    {
        if (DB::table('sub_zones')->whereNull('branch_id')->exists()) {
            throw new RuntimeException('Assign a branch to each sub zone before rolling back the optional branch migration.');
        }

        Schema::table('sub_zones', function (Blueprint $table) {
            $table->dropForeign(['branch_id']);
            $table->foreignId('branch_id')->nullable(false)->change();
            $table->foreign('branch_id')->references('id')->on('branches')->cascadeOnDelete();
        });
    }
};
