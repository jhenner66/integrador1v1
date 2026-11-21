<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();

        if (!$usuario) {
            return response()->json([
                'message' => 'No autenticado.',
            ], 401);
        }

        if (!$usuario->activo) {
            $usuario->currentAccessToken()?->delete();

            return response()->json([
                'message' => 'Tu cuenta ha sido deshabilitada. Contacte al administrador.',
            ], 403);
        }

        return $next($request);
    }
}
