<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureWeddingExists
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->currentWedding()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Lengkapi profil pernikahan terlebih dahulu.',
                    'onboarding_required' => true,
                ], 409);
            }

            return redirect()->route('onboarding');
        }

        return $next($request);
    }
}
