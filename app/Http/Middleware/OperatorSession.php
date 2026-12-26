<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class OperatorSession
{
    public function handle(Request $r, Closure $next)
    {
        $u = $r->user();
        abort_unless($u->is_active, 403);
        if ($u->managed_access && ! $u->hasAnyRole(['admin', 'super-admin'])) {
            if ($r->routeIs('admin.dashboard')) {
                return redirect()->route('admin.operator');
            }
            if ($u->isAccountReseller() && $r->routeIs('admin.customers.create', 'admin.customers.store', 'admin.customers.renew-preview', 'admin.customers.renew-confirm', 'admin.customers.renew-form', 'admin.customers.renew-online')) {
                return $next($r);
            }
            abort_unless($r->routeIs('admin.operator', 'admin.operator.*', 'admin.return-admin'), 403);
        }

        return $next($r);
    }
}
