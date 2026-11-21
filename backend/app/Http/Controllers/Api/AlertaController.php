<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Alerta;
use App\Models\Producto;
use App\Services\AlertaStockService;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AlertaController extends Controller
{
    public function __construct(private AlertaStockService $alertaStockService)
    {
    }

    public function index(Request $request)
    {
        $dias = max(1, min(180, $request->integer('dias', 30)));
        $hoy = now()->startOfDay();
        $limite = $hoy->copy()->addDays($dias);

        $alertas = Alerta::with('producto:id_producto,codigo,nombre,stock,stock_minimo,activo')
            ->where(function ($q) {
                $q->whereNull('id_producto')
                    ->orWhereHas('producto', fn ($qp) => $qp->where('activo', true));
            })
            ->when(!$request->boolean('incluir_atendidas'), fn ($q) => $q->where('atendida', false))
            ->orderByDesc('created_at')
            ->orderByDesc('id_alerta')
            ->get();

        $vencidos = Producto::where('activo', true)
            ->whereNotNull('fecha_vencimiento')
            ->whereDate('fecha_vencimiento', '<', $hoy->toDateString())
            ->select('id_producto', 'codigo', 'nombre', 'stock', 'fecha_vencimiento')
            ->orderBy('fecha_vencimiento')
            ->get()
            ->map(function (Producto $p) use ($hoy) {
                $venc = Carbon::parse($p->fecha_vencimiento)->startOfDay();
                $p->dias_restantes = (int) $hoy->diffInDays($venc, false);

                return $p;
            });

        $proximosAVencer = Producto::where('activo', true)
            ->whereNotNull('fecha_vencimiento')
            ->whereDate('fecha_vencimiento', '>=', $hoy->toDateString())
            ->whereDate('fecha_vencimiento', '<=', $limite->toDateString())
            ->select('id_producto', 'codigo', 'nombre', 'stock', 'fecha_vencimiento')
            ->orderBy('fecha_vencimiento')
            ->get()
            ->map(function (Producto $p) use ($hoy) {
                $venc = Carbon::parse($p->fecha_vencimiento)->startOfDay();
                $p->dias_restantes = (int) $hoy->diffInDays($venc, false);

                return $p;
            });

        return response()->json([
            'alertas' => $alertas,
            'productos_vencidos' => $vencidos,
            'productos_proximos_a_vencer' => $proximosAVencer,
            'dias_filtro' => $dias,
        ]);
    }

    public function resumen()
    {
        $hoy = now()->toDateString();
        $limite = now()->addDays(30)->toDateString();

        $alertasActivas = Alerta::where('atendida', false)
            ->where(function ($q) {
                $q->whereNull('id_producto')
                    ->orWhereHas('producto', fn ($qp) => $qp->where('activo', true));
            })
            ->count();

        $vencidos = Producto::where('activo', true)
            ->whereNotNull('fecha_vencimiento')
            ->whereDate('fecha_vencimiento', '<', $hoy)
            ->count();

        $proximosAVencer = Producto::where('activo', true)
            ->whereNotNull('fecha_vencimiento')
            ->whereDate('fecha_vencimiento', '>=', $hoy)
            ->whereDate('fecha_vencimiento', '<=', $limite)
            ->count();

        return response()->json([
            'alertas_activas' => $alertasActivas,
            'productos_vencidos' => $vencidos,
            'productos_proximos_a_vencer' => $proximosAVencer,
            'total_notificaciones' => $alertasActivas + $vencidos + $proximosAVencer,
        ]);
    }

    public function marcarAtendida(Request $request, Alerta $alerta)
    {
        $alerta->update(['atendida' => true]);

        AuditLogger::log(
            $request->user()->id_usuario,
            'Atención de alerta',
            "Alerta #{$alerta->id_alerta} marcada como atendida"
        );

        return response()->json($alerta->fresh());
    }

    public function marcarTodasAtendidas(Request $request)
    {
        $actualizadas = Alerta::where('atendida', false)->update(['atendida' => true]);

        AuditLogger::log(
            $request->user()->id_usuario,
            'Atención masiva de alertas',
            "Se marcaron {$actualizadas} alertas como atendidas"
        );

        return response()->json([
            'message' => 'Alertas marcadas como atendidas.',
            'actualizadas' => $actualizadas,
        ]);
    }

    public function sincronizar(Request $request)
    {
        $resultado = $this->alertaStockService->sincronizarTodas();

        AuditLogger::log(
            $request->user()->id_usuario,
            'Sincronización de alertas',
            "Creadas: {$resultado['creadas']}, resueltas: {$resultado['resueltas']}"
        );

        return response()->json($resultado);
    }
}
