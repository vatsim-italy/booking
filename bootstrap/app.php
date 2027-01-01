<?php

use App\Http\Middleware\CheckAdminGroup;
use App\Http\Middleware\SentryUser;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Sentry\Laravel\Integration;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
        then: function (): void {
            // Local-only routes are never registered elsewhere, so they cannot be reached even if a check inside them fails.
            if (app()->isLocal()) {
                Route::middleware('web')->group(base_path('routes/local.php'));
            }
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->throttleApi();

        // The container is only reachable through our reverse proxy
        $middleware->trustProxies(
            at: '*',
            headers: Request::HEADER_X_FORWARDED_FOR |
                Request::HEADER_X_FORWARDED_HOST |
                Request::HEADER_X_FORWARDED_PORT |
                Request::HEADER_X_FORWARDED_PROTO |
                Request::HEADER_X_FORWARDED_AWS_ELB,
        );

        $middleware->web(append: [
            CheckAdminGroup::class,
            SentryUser::class,
        ]);

        // It can log a user out, so it has to run before the auth middleware lets them in
        $middleware->prependToPriorityList(
            before: AuthenticatesRequests::class,
            prepend: CheckAdminGroup::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        Integration::handles($exceptions);
    })
    ->create();
