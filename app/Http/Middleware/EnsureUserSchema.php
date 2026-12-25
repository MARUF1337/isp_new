<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserSchema
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('admin', 'admin/*', 'login', 'logout')
            && (! Schema::hasColumn('users', 'deleted_at') || ! Schema::hasTable('user_login_logs'))
            && Schema::hasTable('users')) {
            Cache::store('file')->lock('upgrade-user-management-schema', 120)->block(30, function (): void {
                (require database_path('migrations/2026_12_26_000001_repair_user_management_schema.php'))->up();
            });
        }

        return $next($request);
    }
}
