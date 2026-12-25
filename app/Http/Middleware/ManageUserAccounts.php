<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ManageUserAccounts
{
    public function handle(Request $request, Closure $next)
    {
        $actor = $request->user();
        abort_unless($actor->is_active && $actor->hasAnyRole(['admin', 'super-admin']), 403);
        $target = $request->route('user');
        if ($target && ! $request->isMethodSafe()) {
            abort_if($actor->is($target) || $target->hasRole('super-admin') || ($target->hasRole('admin') && ! $actor->hasRole('super-admin')), 403);
        }

        return $next($request);
    }
}
