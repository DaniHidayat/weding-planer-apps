<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // The invitation preview renders inside a same-origin iframe, so it needs
        // SAMEORIGIN instead of DENY. Everything else keeps clickjacking protection.
        $frameOption = $request->routeIs('planner.invitation.preview', 'planner.invitation.demo.render') ? 'SAMEORIGIN' : 'DENY';

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', $frameOption);
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        return $response;
    }
}
