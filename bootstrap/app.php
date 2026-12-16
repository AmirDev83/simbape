<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Di belakang nginx host (container hanya di 127.0.0.1); perlu agar URL HTTPS benar.
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'menu.access' => \App\Http\Middleware\EnsureMenuAccess::class,
            'credentials.fresh' => \App\Http\Middleware\EnsureCredentialsChanged::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
