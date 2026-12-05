<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureVerifiedContact
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && ($user->hasVerifiedEmail() || $user->phone_verified_at !== null)) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Verifikasi email terlebih dahulu.'], 403);
        }

        return redirect()->route('verification.notice');
    }
}
