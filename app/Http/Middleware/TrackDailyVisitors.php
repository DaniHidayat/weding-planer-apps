<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class TrackDailyVisitors
{
    private const COOKIE_NAME = 'bn_visitor_id';

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->isMethod('get') || $request->user() !== null || ! $response->isSuccessful()) {
            return $response;
        }

        $visitorId = $request->cookie(self::COOKIE_NAME);
        if (! is_string($visitorId) || ! Str::isUuid($visitorId)) {
            $visitorId = (string) Str::uuid();
        }

        $now = now();
        DB::table('daily_visitors')->insertOrIgnore([
            'visitor_date' => $now->toDateString(),
            'visitor_hash' => hash_hmac('sha256', $visitorId, (string) config('app.key')),
            'created_at' => $now,
        ]);

        $response->headers->setCookie(cookie(
            self::COOKIE_NAME,
            $visitorId,
            60 * 24 * 365,
            '/',
            null,
            $request->isSecure(),
            true,
            false,
            'lax',
        ));

        return $response;
    }
}
