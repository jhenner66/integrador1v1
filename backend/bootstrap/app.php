<?php

use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\RolMiddleware;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SecurityInputGuard;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\HandleCors;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Agregar CORS, cabeceras de seguridad e inspección XSS/SQLi globalmente (Vercel / Render)
        $middleware->append(HandleCors::class);
        $middleware->append(SecurityHeaders::class);
        $middleware->appendToGroup('api', SecurityInputGuard::class);

        $middleware->trustProxies(at: [
            '10.0.0.0/8',
            '172.16.0.0/12',
            '192.168.0.0/16',
            '127.0.0.1',
        ]);

        $middleware->alias([
            'rol' => RolMiddleware::class,
            'activo' => EnsureUserIsActive::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
