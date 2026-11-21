<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Alerta;
use App\Models\MovimientoInventario;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Venta;
use App\Services\AuditLogger;
use App\Support\CsvSafe;
use App\Support\SimplePdfGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ReporteController extends Controller
{
    public function inventario(Request $request)
    {
        $hoy = now()->toDateString();
        $limiteVencimiento = now()->addDays(30)->toDateString();

        $resumen = Producto::where('activo', true)
            ->selectRaw('COUNT(*) as total_productos, COALESCE(SUM(stock), 0) as total_unidades, COALESCE(SUM(precio * stock), 0) as valor_total')
            ->first();

        $stockCritico = Producto::where('activo', true)->stockBajo()->count();
        $sinStock = Producto::where('activo', true)->where('stock', '<=', 0)->count();
        $vencidos = Producto::where('activo', true)
            ->whereNotNull('fecha_vencimiento')
            ->whereDate('fecha_vencimiento', '<', $hoy)
            ->count();
        $proximosAVencer = Producto::where('activo', true)
            ->whereNotNull('fecha_vencimiento')
            ->whereDate('fecha_vencimiento', '>=', $hoy)
            ->whereDate('fecha_vencimiento', '<=', $limiteVencimiento)
            ->count();

        $porCategoria = DB::table('productos')
            ->leftJoin('categorias', 'categorias.id_categoria', '=', 'productos.id_categoria')
            ->where('productos.activo', true)
            ->selectRaw("categorias.id_categoria, COALESCE(categorias.nombre, 'Sin categoría') as categoria, COUNT(*) as productos, COALESCE(SUM(productos.stock), 0) as unidades, COALESCE(SUM(productos.precio * productos.stock), 0) as valor_total")
            ->groupBy('categorias.id_categoria', 'categorias.nombre')
            ->orderByDesc('valor_total')
            ->get()
            ->map(fn ($r) => [
                'id_categoria' => $r->id_categoria,
                'categoria' => $r->categoria,
                'productos' => (int) $r->productos,
                'unidades' => (int) $r->unidades,
                'valor_total' => round((float) $r->valor_total, 2),
            ]);

        $productosQuery = $this->construirQueryInventario($request, $hoy, $limiteVencimiento);

        $productos = $productosQuery->get()->map(function (Producto $p) use ($hoy, $limiteVencimiento) {
            $fechaVenc = $p->fecha_vencimiento ? $p->fecha_vencimiento->format('Y-m-d') : null;
            $estado = 'normal';
            if ((int) $p->stock <= 0) {
                $estado = 'agotado';
            } elseif ((int) $p->stock <= (int) $p->stock_minimo) {
                $estado = 'critico';
            }

            return [
                'id_producto' => $p->id_producto,
                'codigo' => $p->codigo,
                'codigo_barras' => $p->codigo_barras,
                'nombre' => $p->nombre,
                'categoria' => $p->categoria->nombre ?? 'Sin categoría',
                'precio' => round((float) $p->precio, 2),
                'stock' => (int) $p->stock,
                'stock_minimo' => (int) $p->stock_minimo,
                'valor_stock' => round((float) $p->precio * (int) $p->stock, 2),
                'fecha_vencimiento' => $fechaVenc,
                'estado_stock' => $estado,
                'vencido' => $fechaVenc !== null && $fechaVenc < $hoy,
                'proximo_vencer' => $fechaVenc !== null && $fechaVenc >= $hoy && $fechaVenc <= $limiteVencimiento,
            ];
        });

        return response()->json([
            'kpis' => [
                'total_productos' => (int) ($resumen->total_productos ?? 0),
                'total_unidades' => (int) ($resumen->total_unidades ?? 0),
                'valor_total' => round((float) ($resumen->valor_total ?? 0), 2),
                'stock_critico' => $stockCritico,
                'sin_stock' => $sinStock,
                'vencidos' => $vencidos,
                'proximos_a_vencer' => $proximosAVencer,
            ],
            'por_categoria' => $porCategoria,
            'productos' => $productos,
        ]);
    }

    public function exportarInventario(Request $request)
    {
        $hoy = now()->toDateString();
        $limiteVencimiento = now()->addDays(30)->toDateString();
        $productos = $this->construirQueryInventario($request, $hoy, $limiteVencimiento)->get();

        $totalUnidades = 0;
        $valorTotal = 0.0;

        $rows = $productos->map(function (Producto $p) use ($hoy, &$totalUnidades, &$valorTotal) {
            $estado = 'Normal';
            if ((int) $p->stock <= 0) {
                $estado = 'Agotado';
            } elseif ((int) $p->stock <= (int) $p->stock_minimo) {
                $estado = 'Stock crítico';
            }
            $venc = $p->fecha_vencimiento ? $p->fecha_vencimiento->format('Y-m-d') : '';
            if ($venc !== '' && $venc < $hoy) {
                $estado .= ' / Vencido';
            }

            $stock = (int) $p->stock;
            $valor = (float) $p->precio * $stock;
            $totalUnidades += $stock;
            $valorTotal += $valor;

            return [
                $p->codigo,
                $p->codigo_barras ?? '',
                $p->nombre,
                $p->categoria->nombre ?? 'Sin categoría',
                number_format((float) $p->precio, 2, '.', ''),
                $stock,
                $p->stock_minimo,
                number_format($valor, 2, '.', ''),
                $venc,
                $estado,
            ];
        })->all();

        if ($rows !== []) {
            $rows[] = [
                'TOTAL',
                '',
                count($rows).' productos',
                'RESUMEN VALORIZADO',
                '',
                $totalUnidades,
                '',
                number_format($valorTotal, 2, '.', ''),
                '',
                '',
            ];
        }

        AuditLogger::log(
            $request->user()->id_usuario,
            'Exportación inventario',
            'Exportó inventario valorizado (CSV)'
        );

        return CsvSafe::streamCsv(
            'reporte_inventario_'.now()->format('Ymd_His').'.csv',
            ['Código', 'Código de Barras', 'Producto', 'Categoría', 'Precio Unit. (S/)', 'Stock', 'Stock Mínimo', 'Valorizado (S/)', 'Vencimiento', 'Estado'],
            $rows
        );
    }

    public function exportarInventarioPdf(Request $request)
    {
        $hoy = now()->toDateString();
        $limiteVencimiento = now()->addDays(30)->toDateString();
        $productos = $this->construirQueryInventario($request, $hoy, $limiteVencimiento)->get();

        $totalUnidades = 0;
        $valorTotal = 0.0;

        $filas = $productos->map(function (Producto $p) use ($hoy, &$totalUnidades, &$valorTotal) {
            $stock = (int) $p->stock;
            $valor = (float) $p->precio * $stock;
            $totalUnidades += $stock;
            $valorTotal += $valor;

            $estado = 'Óptimo';
            if ($stock <= 0) {
                $estado = 'Agotado';
            } elseif ($stock <= (int) $p->stock_minimo) {
                $estado = 'Crítico';
            }
            $venc = $p->fecha_vencimiento ? $p->fecha_vencimiento->format('Y-m-d') : '';
            if ($venc !== '' && $venc < $hoy) {
                $estado = 'Vencido';
            }

            return [
                $p->codigo,
                $p->nombre,
                $p->categoria->nombre ?? 'Sin cat.',
                'S/ '.number_format((float) $p->precio, 2, '.', ','),
                (string) $stock,
                'S/ '.number_format($valor, 2, '.', ','),
                $estado,
            ];
        });

        AuditLogger::log(
            $request->user()->id_usuario,
            'Exportación inventario PDF',
            'Exportó inventario valorizado (PDF)'
        );

        return SimplePdfGenerator::download(
            'reporte_inventario_'.now()->format('Ymd_His').'.pdf',
            'REPORTE DE INVENTARIO VALORIZADO',
            [
                'Fecha de corte: '.now()->format('d/m/Y H:i'),
                'Generado por: '.($request->user()->nombre ?? 'Sistema'),
            ],
            [
                ['label' => 'Código', 'width' => 65, 'align' => 'left'],
                ['label' => 'Producto', 'width' => 155, 'align' => 'left'],
                ['label' => 'Categoría', 'width' => 85, 'align' => 'left'],
                ['label' => 'P. Unit', 'width' => 55, 'align' => 'right'],
                ['label' => 'Stock', 'width' => 45, 'align' => 'right'],
                ['label' => 'Valorizado', 'width' => 60, 'align' => 'right'],
                ['label' => 'Estado', 'width' => 50, 'align' => 'left'],
            ],
            $filas,
            [
                'Productos (SKUs): '.$productos->count(),
                'Existencias totales: '.$totalUnidades.' un.',
                'VALORIZACIÓN TOTAL: S/ '.number_format($valorTotal, 2, '.', ','),
            ]
        );
    }

    public function resumenEjecutivo(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'fecha_inicio' => 'nullable|date',
            'fecha_fin' => 'nullable|date|after_or_equal:fecha_inicio',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $fechaInicio = $request->input('fecha_inicio', now()->subDays(29)->toDateString());
        $fechaFin = $request->input('fecha_fin', now()->toDateString());

        $ventasStats = Venta::whereDate('fecha', '>=', $fechaInicio)
            ->whereDate('fecha', '<=', $fechaFin)
            ->selectRaw('COUNT(*) as cantidad, COALESCE(SUM(total), 0) as total')
            ->first();

        $pedidosRecibidos = Pedido::where('estado', 'recibido')
            ->whereDate('fecha', '>=', $fechaInicio)
            ->whereDate('fecha', '<=', $fechaFin)
            ->selectRaw('COUNT(*) as cantidad, COALESCE(SUM(total), 0) as total')
            ->first();

        $pedidosPendientes = Pedido::whereIn('estado', ['pendiente', 'en_camino'])->count();

        $movimientos = MovimientoInventario::whereDate('fecha', '>=', $fechaInicio)
            ->whereDate('fecha', '<=', $fechaFin)
            ->selectRaw('tipo_movimiento, COUNT(*) as movimientos, COALESCE(SUM(cantidad), 0) as unidades')
            ->groupBy('tipo_movimiento')
            ->get()
            ->keyBy('tipo_movimiento');

        $totalVentas = round((float) ($ventasStats->total ?? 0), 2);
        $totalCompras = round((float) ($pedidosRecibidos->total ?? 0), 2);

        return response()->json([
            'fecha_inicio' => $fechaInicio,
            'fecha_fin' => $fechaFin,
            'ventas' => [
                'cantidad' => (int) ($ventasStats->cantidad ?? 0),
                'total' => $totalVentas,
            ],
            'compras_recibidas' => [
                'cantidad' => (int) ($pedidosRecibidos->cantidad ?? 0),
                'total' => $totalCompras,
            ],
            'balance_operativo' => round($totalVentas - $totalCompras, 2),
            'pedidos_activos' => $pedidosPendientes,
            'movimientos' => [
                'entradas_unidades' => (int) ($movimientos->get('entrada')->unidades ?? 0),
                'entradas_conteo' => (int) ($movimientos->get('entrada')->movimientos ?? 0),
                'salidas_unidades' => (int) ($movimientos->get('salida')->unidades ?? 0),
                'salidas_conteo' => (int) ($movimientos->get('salida')->movimientos ?? 0),
            ],
            'alertas_activas' => Alerta::where('atendida', false)->count(),
        ]);
    }

    private function construirQueryInventario(Request $request, string $hoy, string $limiteVencimiento)
    {
        $query = Producto::with('categoria:id_categoria,nombre')->where('activo', true);

        if ($request->filled('id_categoria')) {
            $query->where('id_categoria', $request->id_categoria);
        }

        match ($request->input('estado_stock')) {
            'critico' => $query->stockBajo(),
            'agotado' => $query->where('stock', '<=', 0),
            'vencido' => $query->whereNotNull('fecha_vencimiento')->whereDate('fecha_vencimiento', '<', $hoy),
            'por_vencer' => $query->whereNotNull('fecha_vencimiento')
                ->whereDate('fecha_vencimiento', '>=', $hoy)
                ->whereDate('fecha_vencimiento', '<=', $limiteVencimiento),
            default => null,
        };

        return match ($request->input('orden')) {
            'valor_desc' => $query->orderByRaw('(precio * stock) DESC'),
            'stock_asc' => $query->orderBy('stock'),
            'stock_desc' => $query->orderByDesc('stock'),
            default => $query->orderBy('nombre'),
        };
    }
}
