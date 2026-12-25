<?php

namespace App\Providers;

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
            if (! Schema::hasTable('broadcast_notifications')) {
                \Illuminate\Support\Facades\Cache::store('file')->lock('upgrade-broadcast-notifications', 120)->block(30, function (): void {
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
        } catch (\Throwable $e) {
            // Never block the request if the DB is unreachable during boot.
        }
    }
}
