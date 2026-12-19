<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureInstalled
{
    public function handle(Request $request, Closure $next): Response
    {
        try {
            $installed = Setting::get('app.installed', false) === true;
        } catch (\Throwable) {
            $installed = false;
        }

        if (!$installed && !$request->is('install*')) {
            return redirect()->route('installer.welcome');
        }

        return $next($request);
    }
}