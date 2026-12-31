<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class TrackUserActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $user = $request->user();
        if (
            $user === null
            || $user->role === 'admin'
            || ! $request->isMethod('get')
            || $request->is('api/*')
            || ! $response->isSuccessful()
        ) {
            return $response;
        }

        $now = now();
        $date = $now->toDateString();
        $hour = (int) $now->format('G');
        $userAgent = Str::limit((string) $request->userAgent(), 255, '');

        DB::table('user_activity_daily')->upsert(
            [[
                'user_id' => $user->id,
                'activity_date' => $date,
                'hits' => 1,
                'first_seen_at' => $now,
                'last_seen_at' => $now,
                'last_ip' => $request->ip(),
                'last_user_agent' => $userAgent ?: null,
                'created_at' => $now,
                'updated_at' => $now,
            ]],
            ['user_id', 'activity_date'],
            [
                'hits' => DB::raw('hits + 1'),
                'last_seen_at' => $now,
                'last_ip' => $request->ip(),
                'last_user_agent' => $userAgent ?: null,
                'updated_at' => $now,
            ],
        );

        DB::table('user_activity_hourly')->upsert(
            [[
                'user_id' => $user->id,
                'activity_date' => $date,
                'activity_hour' => $hour,
                'hits' => 1,
                'first_seen_at' => $now,
                'last_seen_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]],
            ['user_id', 'activity_date', 'activity_hour'],
            [
                'hits' => DB::raw('hits + 1'),
                'last_seen_at' => $now,
                'updated_at' => $now,
            ],
        );

        return $response;
    }
}
