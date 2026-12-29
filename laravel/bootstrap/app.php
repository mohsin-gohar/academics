<?php

use App\Http\Middleware\EnforceSession;
use App\Http\Middleware\RoleMiddleware;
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
        $middleware->alias([
            'enforce.session' => EnforceSession::class,
            'role' => RoleMiddleware::class,
            'parent.only' => \App\Http\Middleware\ParentOnly::class,
            'turnstile' => \App\Http\Middleware\RequireTurnstile::class,
        ]);

        $middleware->web(prepend: [\App\Http\Middleware\PrivateWebResponse::class]);
        $middleware->web(append: [
            EnforceSession::class,
            \App\Http\Middleware\EnforceClerkSession::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
