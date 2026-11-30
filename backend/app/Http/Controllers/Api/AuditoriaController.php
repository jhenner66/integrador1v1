<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EventoSeguridad;
use App\Models\HistorialUsuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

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

        if ($request->filled('nivel') && Schema::hasColumn('historial_usuario', 'nivel')) {
            $query->where('nivel', strtoupper(trim((string) $request->nivel)));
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

    /**
     * Endpoint integral para Prueba 24 (Registro de Eventos de Seguridad)
     * y Prueba 17 (Verificación del Cifrado de Contraseñas y Estado de Bloqueo).
     */
    public function seguridad(Request $request)
    {
        $eventosPaginados = [
            'data' => [],
            'current_page' => 1,
            'last_page' => 1,
            'total' => 0,
        ];
        $consolaLogs = [];
        $resumen = [
            'total_eventos' => 0,
            'info' => 0,
            'warn' => 0,
            'error' => 0,
            'cuentas_bloqueadas' => 0,
            'todas_cifradas_bcrypt' => true,
        ];

        if (Schema::hasTable('eventos_seguridad')) {
            $query = EventoSeguridad::with('usuario:id_usuario,nombre,email,rol');

            if ($request->filled('nivel')) {
                $query->where('nivel', strtoupper(trim((string) $request->nivel)));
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
                    $q->where('tipo_evento', 'like', "%{$texto}%")
                        ->orWhere('detalle', 'like', "%{$texto}%")
                        ->orWhere('email_referencia', 'like', "%{$texto}%")
                        ->orWhere('ip_origen', 'like', "%{$texto}%");
                });
            }

            $perPage = max(1, min(100, $request->integer('per_page', 20)));
            $paginado = $query->orderByDesc('fecha')->orderByDesc('id_evento')->paginate($perPage);
            $eventosPaginados = $paginado->toArray();

            $resumen['total_eventos'] = EventoSeguridad::count();
            $resumen['info'] = EventoSeguridad::where('nivel', 'INFO')->count();
            $resumen['warn'] = EventoSeguridad::where('nivel', 'WARN')->count();
            $resumen['error'] = EventoSeguridad::where('nivel', 'ERROR')->count();

            $recientes = EventoSeguridad::orderByDesc('fecha')->orderByDesc('id_evento')->limit(35)->get();
            foreach ($recientes as $ev) {
                $hora = $ev->fecha ? $ev->fecha->format('Y-m-d H:i:s,v') : now()->format('Y-m-d H:i:s,000');
                $consolaLogs[] = [
                    'id_evento' => $ev->id_evento,
                    'nivel' => $ev->nivel,
                    'fecha_iso' => $ev->fecha?->toIso8601String(),
                    'linea' => sprintf(
                        '%s |-%-5s in SecurityEventLogger [modulo=%s ip=%s ref=%s] - %s | %s',
                        $hora,
                        $ev->nivel,
                        $ev->modulo ?: 'seguridad',
                        $ev->ip_origen ?: '127.0.0.1',
                        $ev->email_referencia ?: ($ev->id_usuario ? 'uid#'.$ev->id_usuario : 'anonimo'),
                        $ev->tipo_evento,
                        $ev->detalle
                    ),
                ];
            }
        }

        // Inspección segura de columnas de seguridad en tabla usuarios (Prueba 17)
        $tieneIntentos = Schema::hasColumn('usuarios', 'intentos_fallidos');
        $tieneBloqueo = Schema::hasColumn('usuarios', 'bloqueado_hasta');

        $columnas = ['id_usuario', 'nombre', 'email', 'rol', 'password', 'activo'];
        if ($tieneIntentos) {
            $columnas[] = 'intentos_fallidos';
        }
        if ($tieneBloqueo) {
            $columnas[] = 'bloqueado_hasta';
        }

        $filasUsuarios = DB::table('usuarios')->select($columnas)->orderBy('id_usuario')->get();
        $verificacionCifrado = [];
        $todasCifradas = true;
        $cuentasBloqueadas = 0;

        foreach ($filasUsuarios as $u) {
            $hash = (string) ($u->password ?? '');
            $esBcrypt = str_starts_with($hash, '$2y$') || str_starts_with($hash, '$2b$') || str_starts_with($hash, '$2a$');
            $esArgon = str_starts_with($hash, '$argon2');
            $esCifradoSeguro = ($esBcrypt || $esArgon) && strlen($hash) >= 50;

            if (!$esCifradoSeguro) {
                $todasCifradas = false;
            }

            $coste = null;
            if ($esBcrypt && preg_match('/^\$2[yba]\$(\d{2})\$/', $hash, $m)) {
                $coste = (int) $m[1];
            }

            $muestraEnmascarada = strlen($hash) >= 16
                ? substr($hash, 0, 14).'••••••••••••••••••••••••'
                : '••••••••';

            $bloqueadoHasta = $tieneBloqueo ? $u->bloqueado_hasta : null;
            $bloqueoActivo = $bloqueadoHasta !== null && strtotime((string) $bloqueadoHasta) > now()->timestamp;
            if ($bloqueoActivo) {
                $cuentasBloqueadas++;
            }

            $verificacionCifrado[] = [
                'id_usuario' => (int) $u->id_usuario,
                'nombre' => $u->nombre,
                'email' => $u->email,
                'rol' => $u->rol,
                'algoritmo_hash' => $esBcrypt ? 'Bcrypt (Blowfish)' : ($esArgon ? 'Argon2id' : 'Desconocido'),
                'coste_rounds' => $coste,
                'password_hash_muestra' => $muestraEnmascarada,
                'longitud_hash' => strlen($hash),
                'en_texto_plano' => !$esCifradoSeguro,
                'estado_activo' => (bool) $u->activo,
                'intentos_fallidos' => $tieneIntentos ? (int) ($u->intentos_fallidos ?? 0) : 0,
                'bloqueado_hasta' => $bloqueadoHasta,
                'bloqueo_activo' => $bloqueoActivo,
            ];
        }

        $resumen['todas_cifradas_bcrypt'] = $todasCifradas;
        $resumen['cuentas_bloqueadas'] = $cuentasBloqueadas;

        return response()->json([
            'resumen' => $resumen,
            'eventos' => $eventosPaginados,
            'consola_logs' => $consolaLogs,
            'verificacion_cifrado' => $verificacionCifrado,
        ]);
    }
}
