<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('auth-login', function (Request $request) {
            $identificador = strtolower((string) ($request->input('email') ?? $request->input('dni') ?? 'anon'));

            return Limit::perMinute(10)
                ->by($request->ip().'|'.$identificador)
                ->response(function () {
                    return response()->json([
                        'message' => 'Demasiados intentos de inicio de sesión. Espera un minuto e inténtalo nuevamente.',
                    ], 429);
                });
        });

        RateLimiter::for('auth-register', function (Request $request) {
            return Limit::perMinute(5)
                ->by((string) $request->ip())
                ->response(function () {
                    return response()->json([
                        'message' => 'Demasiados intentos de registro desde esta dirección. Inténtalo en un minuto.',
                    ], 429);
                });
        });

        RateLimiter::for('api', function (Request $request) {
            $key = $request->user()?->id_usuario ?: $request->ip();

            return Limit::perMinute(120)
                ->by((string) $key)
                ->response(function () {
                    return response()->json([
                        'message' => 'Has excedido el límite de peticiones por minuto. Inténtalo nuevamente en breve.',
                    ], 429);
                });
        });
    }
}
