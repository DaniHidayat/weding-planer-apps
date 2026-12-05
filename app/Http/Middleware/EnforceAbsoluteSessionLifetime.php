<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnforceAbsoluteSessionLifetime
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $expiresAt = $request->session()->get('auth_absolute_expires_at');

            if (! is_numeric($expiresAt) || now()->timestamp >= (int) $expiresAt) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                if ($request->expectsJson()) {
                    return response()->json(['message' => 'Sesi telah berakhir. Silakan masuk kembali.'], 401);
                }

                return redirect()->route('login')->withErrors([
                    'email' => 'Sesi telah berakhir. Silakan masuk kembali.',
                ]);
            }
        }

        return $next($request);
    }
}
