<?php

namespace App\Providers;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \App\Models\Customer::observe(\App\Support\ClientEvents::class);

        // Self-healing: ensure broadcast_notifications exists (production may not have run migrations).
        try {
            // Self-healing: ensure broadcast_notifications, media_links exist
            // and olt_devices has all required columns
            Schema::defaultStringLength(191);

            if (! Schema::hasTable('broadcast_notifications')) {
                Cache::store('file')->lock('upgrade-broadcast-notifications', 120)->block(30, function (): void {
                    (require database_path('migrations/2026_12_25_000000_create_broadcast_notifications_table.php'))->up();
                });
            }

            if (! Schema::hasTable('media_links')) {
                Schema::create('media_links', function ($table) {
                    $table->id();
                    $table->string('type')->default('ftp');
                    $table->string('title');
                    $table->string('url');
                    $table->text('description')->nullable();
                    $table->integer('sort_order')->default(0);
                    $table->boolean('status')->default(true);
                    $table->timestamps();
                });
            }

            // Ensure olt_devices has connection_protocol column (self-healing for production)
            if (Schema::hasTable('olt_devices') && ! Schema::hasColumn('olt_devices', 'connection_protocol')) {
                Schema::table('olt_devices', function ($table) {
                    $table->string('connection_protocol', 10)->default('snmp')->after('host');
                    $table->string('web_protocol', 5)->default('http')->after('snmp_version');
                    $table->unsignedInteger('web_port')->default(80)->after('web_protocol');
                    $table->unsignedInteger('telnet_port')->default(23)->after('web_port');
                    $table->string('web_username')->nullable()->after('telnet_port');
                    $table->text('web_password')->nullable()->after('web_username');
                    $table->string('telnet_username')->nullable()->after('telnet_port');
                    $table->text('telnet_password')->nullable()->after('telnet_username');
                    $table->string('snmp_username')->nullable()->after('snmp_version');
                    $table->string('snmp_security_level', 20)->nullable()->after('snmp_username');
                    $table->string('snmp_auth_protocol', 20)->nullable()->after('snmp_security_level');
                    $table->text('snmp_auth_password')->nullable()->after('snmp_auth_protocol');
                    $table->string('snmp_privacy_protocol', 20)->nullable()->after('snmp_auth_password');
                    $table->text('snmp_privacy_password')->nullable()->after('snmp_privacy_protocol');
                    $table->string('location')->nullable()->after('firmware_version');
                    $table->text('description')->nullable()->after('location');
                });
            }
        } catch (\Throwable $e) {
            // Never block the request if the DB is unreachable during boot.
        }

        // Self-healing: pon_type (GPON/EPON selector) for production.
        try {
            if (Schema::hasTable('olt_devices') && ! Schema::hasColumn('olt_devices', 'pon_type')) {
                Schema::table('olt_devices', function ($table) {
                    $table->string('pon_type', 10)->default('gpon')->after('connection_protocol');
                });
            }
        } catch (\Throwable $e) {
            // Never block the request if the DB is unreachable during boot.
        }
    }
}
