<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\HistorialUsuario;
use Illuminate\Http\Request;

class AuditoriaController extends Controller
{
    public function index(Request $request)
    {
        $query = HistorialUsuario::with('usuario:id_usuario,nombre,email,rol');

        if ($request->filled('id_usuario')) {
            $query->where('id_usuario', $request->id_usuario);
        }

        if ($request->filled('accion')) {
            $query->where('accion', 'like', '%'.trim((string) $request->accion).'%');
        }

        if ($request->filled('fecha_inicio')) {
            $query->whereDate('fecha', '>=', $request->fecha_inicio);
        }

        if ($request->filled('fecha_fin')) {
            $query->whereDate('fecha', '<=', $request->fecha_fin);
        }

        if ($request->filled('buscar')) {
            $texto = trim((string) $request->buscar);
            $query->where(function ($q) use ($texto) {
                $q->where('accion', 'like', "%{$texto}%")
                    ->orWhere('detalle', 'like', "%{$texto}%")
                    ->orWhereHas('usuario', function ($qu) use ($texto) {
                        $qu->where('nombre', 'like', "%{$texto}%")
                            ->orWhere('email', 'like', "%{$texto}%");
                    });
            });
        }

        $perPage = max(1, min(100, $request->integer('per_page', 25)));

        return response()->json(
            $query->orderByDesc('fecha')->orderByDesc('id_historial')->paginate($perPage)
        );
    }
}
