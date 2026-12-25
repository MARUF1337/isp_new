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
        // Self-healing: ensure broadcast_notifications exists (production may not have run migrations).
        try {
            if (! Schema::hasTable('broadcast_notifications')) {
                Schema::create('broadcast_notifications', function ($table) {
                    $table->id();
                    $table->string('category')->default('general');
                    $table->string('title');
                    $table->text('message');
                    $table->string('code')->nullable();
                    $table->string('priority')->default('normal');
                    $table->string('display_type')->default('popup');
                    $table->string('status')->default('active');
                    $table->string('target_audience')->default('all');
                    $table->timestamp('start_date')->nullable();
                    $table->timestamp('end_date')->nullable();
                    $table->boolean('dismissible')->default(true);
                    $table->boolean('pinned')->default(false);
                    $table->integer('sort_order')->default(0);
                    $table->timestamps();
                    $table->softDeletes();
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
