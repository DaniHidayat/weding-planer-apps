<?php

use App\Http\Middleware\EnforceAbsoluteSessionLifetime;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureVerifiedContact;
use App\Http\Middleware\EnsureWeddingExists;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RequirePasswordChange;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\TrackUserActivity;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withCommands([__DIR__.'/../app/Console/Commands'])
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->append(SecurityHeaders::class);
        $middleware->validateCsrfTokens(except: [
            'payments/midtrans/notification',
        ]);
        $middleware->web(append: [
            HandleInertiaRequests::class,
            TrackUserActivity::class,
        ]);
        $middleware->alias([
            'absolute.session' => EnforceAbsoluteSessionLifetime::class,
            'verified.contact' => EnsureVerifiedContact::class,
            'wedding' => EnsureWeddingExists::class,
            'admin' => EnsureAdmin::class,
            'password.change' => RequirePasswordChange::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
