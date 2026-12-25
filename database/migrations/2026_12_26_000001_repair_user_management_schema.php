<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'deleted_at') || ! Schema::hasTable('user_login_logs')) {
            (require __DIR__.'/2026_12_25_000001_add_user_management.php')->up();
        }
    }

    public function down(): void
    {
        // The original migration owns these columns and tables.
    }
};
