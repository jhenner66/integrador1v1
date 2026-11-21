<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Alerta;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Venta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $ahora = now();
        $inicioMes = $ahora->copy()->startOfMonth();
        $finMes = $ahora->copy()->endOfMonth();
        $inicioMesAnterior = $ahora->copy()->subMonthNoOverflow()->startOfMonth();
        $finMesAnterior = $ahora->copy()->subMonthNoOverflow()->endOfMonth();

        $productosStockBajo = Producto::stockBajo()->where('activo', true)->count();

        $ventasDelMes = (float) Venta::whereBetween('fecha', [$inicioMes, $finMes])->sum('total');
        $ventasMesAnterior = (float) Venta::whereBetween('fecha', [$inicioMesAnterior, $finMesAnterior])->sum('total');

        $variacion = $ventasMesAnterior > 0
            ? round((($ventasDelMes - $ventasMesAnterior) / $ventasMesAnterior) * 100, 1)
            : null;

        $ventasHoy = (float) Venta::whereDate('fecha', $ahora->toDateString())->sum('total');
        $numVentasHoy = Venta::whereDate('fecha', $ahora->toDateString())->count();

        $desde7 = $ahora->copy()->subDays(6)->startOfDay();
        $ventasAgrupadas = Venta::selectRaw('DATE(fecha) as dia, COUNT(*) as num_ventas, SUM(total) as total')
            ->where('fecha', '>=', $desde7)
            ->groupBy('dia')
            ->orderBy('dia')
            ->get()
            ->keyBy(fn ($item) => substr((string) $item->dia, 0, 10));

        $ventasUltimos7Dias = collect(range(6, 0))->map(function (int $offset) use ($ahora, $ventasAgrupadas) {
            $dia = $ahora->copy()->subDays($offset)->toDateString();
            $registro = $ventasAgrupadas->get($dia);

            return [
                'dia' => $dia,
                'num_ventas' => $registro ? (int) $registro->num_ventas : 0,
                'total' => $registro ? round((float) $registro->total, 2) : 0.0,
            ];
        })->values();

        $rotacionInventario = DB::table('detalle_ventas')
            ->join('productos', 'productos.id_producto', '=', 'detalle_ventas.id_producto')
            ->selectRaw('productos.id_producto, productos.codigo, productos.nombre, SUM(detalle_ventas.cantidad) as unidades_vendidas, SUM(detalle_ventas.cantidad * detalle_ventas.precio_unitario) as ingresos')
            ->groupBy('productos.id_producto', 'productos.codigo', 'productos.nombre')
            ->orderByDesc('unidades_vendidas')
            ->limit(5)
            ->get()
            ->map(fn ($r) => [
                'id_producto' => (int) $r->id_producto,
                'codigo' => $r->codigo,
                'nombre' => $r->nombre,
                'unidades_vendidas' => (int) $r->unidades_vendidas,
                'ingresos' => round((float) $r->ingresos, 2),
            ]);

        $ventasPorCategoria = DB::table('detalle_ventas')
            ->join('ventas', 'ventas.id_venta', '=', 'detalle_ventas.id_venta')
            ->join('productos', 'productos.id_producto', '=', 'detalle_ventas.id_producto')
            ->leftJoin('categorias', 'categorias.id_categoria', '=', 'productos.id_categoria')
            ->selectRaw("COALESCE(categorias.nombre, 'Sin categoría') as categoria, SUM(detalle_ventas.cantidad * detalle_ventas.precio_unitario) as total")
            ->whereBetween('ventas.fecha', [$inicioMes, $finMes])
            ->groupBy('categorias.id_categoria', 'categorias.nombre')
            ->orderByDesc('total')
            ->limit(6)
            ->get()
            ->map(fn ($r) => [
                'categoria' => $r->categoria,
                'total' => round((float) $r->total, 2),
            ]);

        $productosStockBajoLista = Producto::stockBajo()
            ->where('activo', true)
            ->select('id_producto', 'codigo', 'nombre', 'stock', 'stock_minimo')
            ->orderBy('stock')
            ->limit(10)
            ->get();

        $pedidosPendientes = Pedido::where('estado', 'pendiente')->count();

        $alertasPendientes = Alerta::where('atendida', false)
            ->where(function ($q) {
                $q->whereNull('id_producto')
                    ->orWhereHas('producto', fn ($qp) => $qp->where('activo', true));
            })
            ->count();

        $hoy = $ahora->toDateString();
        $productosVencidos = Producto::where('activo', true)
            ->whereNotNull('fecha_vencimiento')
            ->whereDate('fecha_vencimiento', '<', $hoy)
            ->count();

        $productosProximosAVencer = Producto::where('activo', true)
            ->whereNotNull('fecha_vencimiento')
            ->whereDate('fecha_vencimiento', '>=', $hoy)
            ->whereDate('fecha_vencimiento', '<=', $ahora->copy()->addDays(30)->toDateString())
            ->count();

        $resumenInventario = Producto::where('activo', true)
            ->selectRaw('COUNT(*) as total_activos, COALESCE(SUM(precio * stock), 0) as valor_inventario')
            ->first();

        return response()->json([
            'alertas_stock_bajo' => $productosStockBajo,
            'alertas_pendientes' => $alertasPendientes,
            'productos_vencidos' => $productosVencidos,
            'productos_proximos_a_vencer' => $productosProximosAVencer,
            'total_productos_activos' => (int) ($resumenInventario->total_activos ?? 0),
            'valor_inventario' => round((float) ($resumenInventario->valor_inventario ?? 0), 2),
            'ventas_hoy' => round($ventasHoy, 2),
            'num_ventas_hoy' => $numVentasHoy,
            'ventas_del_mes' => round($ventasDelMes, 2),
            'variacion_ventas_pct' => $variacion,
            'ventas_ultimos_7_dias' => $ventasUltimos7Dias,
            'rotacion_inventario_top5' => $rotacionInventario,
            'ventas_por_categoria' => $ventasPorCategoria,
            'productos_stock_bajo' => $productosStockBajoLista,
            'pedidos_pendientes' => $pedidosPendientes,
        ]);
    }
}
