<?php

use App\Http\Middleware\EnforceSession;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\TrustProxies;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Forwarded headers are trusted only for the proxies explicitly
        // configured in config/security.php (TRUSTED_PROXIES env, empty by
        // default). With no proxies listed, Symfony ignores X-Forwarded-*
        // entirely, so a direct client cannot spoof its IP. The proxy list
        // is resolved at request time by the subclassed middleware because
        // config() is not available this early in the bootstrap.
        $middleware->replace(\Illuminate\Http\Middleware\TrustProxies::class, TrustProxies::class);

        $middleware->alias([
            'enforce.session' => EnforceSession::class,
            'role' => RoleMiddleware::class,
            'role.only' => EnsureRole::class,
            'parent.only' => \App\Http\Middleware\ParentOnly::class,
        ]);

        $middleware->web(append: [
            EnforceSession::class,
            SecurityHeaders::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
