<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class OperatorSession
{
    public function handle(Request $r, Closure $next)
    {
        $response = $this->authorizeRequest($r, $next);
        if (!$r->isMethodSafe() && $response->getStatusCode() < 400 && !$r->session()->has('errors')
            && !$r->session()->has('error') && $r->user()) {
            $plan = $r->routeIs('admin.packages.store','admin.packages.update','admin.packages.toggle','admin.packages.destroy');
            $target = $r->route('package') ?? $r->route('customer') ?? $r->route('user');
            try {
                \Illuminate\Support\Facades\DB::table('report_events')->insert([
                    'kind'=>$plan ? 'plan' : 'activity', 'user_id'=>$r->user()->id, 'ip'=>$r->ip(),
                    'description'=>$r->route()->getName().' '.(is_object($target) ? $target->getKey() : $target),
                    'created_at'=>now(),
                ]);
            } catch (\Throwable $error) {
                report($error);
            }
        }
        return $response;
    }

    private function authorizeRequest(Request $r, Closure $next)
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
