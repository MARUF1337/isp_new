<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UserLoginLog
{
    public static function record(User $user, Request $request, string $method, ?int $actor = null): void
    {
        $agent = (string) $request->userAgent();
        $browser = self::matchAgent($agent, ['Edg' => 'Edge', 'OPR' => 'Opera', 'Firefox' => 'Firefox', 'FxiOS' => 'Firefox', 'Chrome' => 'Chrome', 'CriOS' => 'Chrome', 'Safari' => 'Safari']);
        $os = self::matchAgent($agent, ['Android' => 'Android', 'iPhone' => 'iOS', 'iPad' => 'iPadOS', 'Windows' => 'Windows', 'Macintosh' => 'macOS', 'Linux' => 'Linux']);
        DB::table('user_login_logs')->insert([
            'user_id' => $user->id, 'actor_id' => $actor, 'method' => $method, 'ip' => $request->ip(),
            'browser' => $browser, 'os' => $os, 'created_at' => now(),
        ]);
    }

    private static function matchAgent(string $agent, array $names): string
    {
        foreach ($names as $token => $name) {
            if (str_contains($agent, $token)) {
                return $name;
            }
        }
        return 'Unknown';
    }
}
