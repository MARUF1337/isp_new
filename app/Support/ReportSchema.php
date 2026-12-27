<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

final class ReportSchema
{
    // FTP upgrades can skip Artisan. Run MySQL DDL before billing transactions.
    public static function ensure(): void
    {
        if (Schema::hasColumns('customers', ['pop_user_id', 'is_vip', 'expiration_time'])
            && Schema::hasColumn('payments', 'pop_debit')
            && Schema::hasTable('report_events')) {
            return;
        }

        Cache::store('file')->lock('upgrade-report-dimensions', 120)->block(30, function (): void {
            (require database_path('migrations/2026_12_26_235959_add_expiration_time_to_customers.php'))->up();
            (require database_path('migrations/2026_12_27_000002_report_dimensions.php'))->up();
        });
    }
}
