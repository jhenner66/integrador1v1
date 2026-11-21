<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DetalleVenta;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Models\Venta;
use App\Services\AlertaStockService;
use App\Services\AuditLogger;
use App\Support\CsvSafe;
use App\Support\SimplePdfGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class VentaController extends Controller
{
    public function __construct(private AlertaStockService $alertaStockService)
    {
    }

    public function index(Request $request)
    {
        $query = Venta::with([
            'usuario:id_usuario,nombre,rol,dni',
            'detalles.producto:id_producto,nombre,codigo',
        ])->withCount('detalles');

        if ($request->filled('fecha_inicio')) {
            $query->whereDate('fecha', '>=', $request->fecha_inicio);
        }
        if ($request->filled('fecha_fin')) {
            $query->whereDate('fecha', '<=', $request->fecha_fin);
        }

        if ($request->input('tipo_comprobante') === 'factura') {
            $query->where('comprobante', 'like', 'FAC-%');
        } elseif ($request->input('tipo_comprobante') === 'boleta') {
            $query->where('comprobante', 'like', 'BOL-%');
        }

        if ($request->filled('buscar')) {
            $texto = trim((string) $request->buscar);
            $query->where(function ($q) use ($texto) {
                $q->where('comprobante', 'like', "%{$texto}%")
                    ->orWhereHas('usuario', function ($qu) use ($texto) {
                        $qu->where('nombre', 'like', "%{$texto}%")
                            ->orWhere('dni', 'like', "%{$texto}%");
                    });
            });
        }

        $perPage = max(1, min(200, $request->integer('per_page', 15)));

        return response()->json(
            $query->orderByDesc('fecha')->orderByDesc('id_venta')->paginate($perPage)
        );
    }

    public function misCompras(Request $request)
    {
        $query = Venta::with(['detalles.producto:id_producto,nombre,codigo'])
            ->withCount('detalles')
            ->where('id_usuario', $request->user()->id_usuario);

        if ($request->filled('fecha_inicio')) {
            $query->whereDate('fecha', '>=', $request->fecha_inicio);
        }
        if ($request->filled('fecha_fin')) {
            $query->whereDate('fecha', '<=', $request->fecha_fin);
        }

        $perPage = max(1, min(100, $request->integer('per_page', 15)));

        return response()->json(
            $query->orderByDesc('fecha')->orderByDesc('id_venta')->paginate($perPage)
        );
    }

    public function show(Request $request, Venta $venta)
    {
        $usuario = $request->user();

        if ($usuario->rol === 'cliente' && (int) $venta->id_usuario !== (int) $usuario->id_usuario) {
            return response()->json(['message' => 'No tienes permisos para ver este comprobante.'], 403);
        }

        return response()->json(
            $venta->load([
                'usuario:id_usuario,nombre,rol,dni,email',
                'detalles.producto:id_producto,nombre,codigo',
            ])
        );
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'detalles' => 'required|array|min:1',
            'detalles.*.id_producto' => 'required|integer|exists:productos,id_producto',
            'detalles.*.cantidad' => 'required|integer|min:1',
            'tipo_comprobante' => 'nullable|in:boleta,factura',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Consolidar productos repetidos antes de validar stock y bloquear filas
        $cantidadesPorProducto = [];
        foreach ($request->detalles as $item) {
            $idProd = (int) $item['id_producto'];
            $cantidadesPorProducto[$idProd] = ($cantidadesPorProducto[$idProd] ?? 0) + (int) $item['cantidad'];
        }
        ksort($cantidadesPorProducto);

        $prefijo = $request->input('tipo_comprobante') === 'factura' ? 'FAC-' : 'BOL-';

        try {
            $venta = DB::transaction(function () use ($request, $cantidadesPorProducto, $prefijo) {
                $total = 0;
                $detallesValidados = [];

                foreach ($cantidadesPorProducto as $idProd => $cantidad) {
                    $producto = Producto::whereKey($idProd)->lockForUpdate()->firstOrFail();

                    if (!$producto->activo) {
                        throw new \RuntimeException("El producto {$producto->nombre} no está disponible para la venta.");
                    }

                    if ($producto->stock < $cantidad) {
                        throw new \RuntimeException("Stock insuficiente para {$producto->nombre}. Disponible: {$producto->stock}.");
                    }

                    $subtotal = round((float) $producto->precio * $cantidad, 2);
                    $total += $subtotal;

                    $detallesValidados[] = [
                        'producto' => $producto,
                        'cantidad' => $cantidad,
                        'precio_unitario' => $producto->precio,
                    ];
                }

                $venta = Venta::create([
                    'id_usuario' => $request->user()->id_usuario,
                    'fecha' => now(),
                    'total' => round($total, 2),
                    'comprobante' => 'TMP-'.substr(bin2hex(random_bytes(6)), 0, 12),
                ]);

                $venta->update([
                    'comprobante' => $prefijo.str_pad((string) $venta->id_venta, 6, '0', STR_PAD_LEFT),
                ]);

                foreach ($detallesValidados as $d) {
                    DetalleVenta::create([
                        'id_venta' => $venta->id_venta,
                        'id_producto' => $d['producto']->id_producto,
                        'cantidad' => $d['cantidad'],
                        'precio_unitario' => $d['precio_unitario'],
                    ]);

                    $d['producto']->stock -= $d['cantidad'];
                    $d['producto']->save();

                    MovimientoInventario::create([
                        'id_producto' => $d['producto']->id_producto,
                        'id_usuario' => $request->user()->id_usuario,
                        'tipo_movimiento' => 'salida',
                        'cantidad' => $d['cantidad'],
                        'motivo' => 'Venta '.$venta->comprobante,
                        'referencia_tipo' => 'venta',
                        'referencia_id' => $venta->id_venta,
                        'fecha' => now(),
                    ]);

                    $this->alertaStockService->evaluar($d['producto']);
                }

                AuditLogger::log(
                    $request->user()->id_usuario,
                    'Registro de venta',
                    "Comprobante {$venta->comprobante} por S/ ".number_format((float) $venta->total, 2)
                );

                return $venta;
            });
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(
            $venta->fresh()->load(['usuario:id_usuario,nombre,rol', 'detalles.producto:id_producto,nombre,codigo']),
            201
        );
    }

    public function reporte(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'fecha_inicio' => 'nullable|date',
            'fecha_fin' => 'nullable|date|after_or_equal:fecha_inicio',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $fechaInicio = $request->input('fecha_inicio', now()->subDays(6)->toDateString());
        $fechaFin = $request->input('fecha_fin', now()->toDateString());

        $ventasPorDia = Venta::selectRaw('DATE(fecha) as dia, COUNT(*) as num_ventas, SUM(total) as total')
            ->whereDate('fecha', '>=', $fechaInicio)
            ->whereDate('fecha', '<=', $fechaFin)
            ->groupBy('dia')
            ->orderBy('dia')
            ->get();

        $totalGeneral = (float) $ventasPorDia->sum('total');
        $totalVentas = (int) $ventasPorDia->sum('num_ventas');
        $ticketPromedio = $totalVentas > 0 ? round($totalGeneral / $totalVentas, 2) : 0.0;

        $unidadesVendidas = (int) DB::table('detalle_ventas')
            ->join('ventas', 'ventas.id_venta', '=', 'detalle_ventas.id_venta')
            ->whereDate('ventas.fecha', '>=', $fechaInicio)
            ->whereDate('ventas.fecha', '<=', $fechaFin)
            ->sum('detalle_ventas.cantidad');

        $topProductos = DB::table('detalle_ventas')
            ->join('ventas', 'ventas.id_venta', '=', 'detalle_ventas.id_venta')
            ->join('productos', 'productos.id_producto', '=', 'detalle_ventas.id_producto')
            ->selectRaw('productos.id_producto, productos.codigo, productos.nombre, SUM(detalle_ventas.cantidad) as unidades, SUM(detalle_ventas.cantidad * detalle_ventas.precio_unitario) as ingresos')
            ->whereDate('ventas.fecha', '>=', $fechaInicio)
            ->whereDate('ventas.fecha', '<=', $fechaFin)
            ->groupBy('productos.id_producto', 'productos.codigo', 'productos.nombre')
            ->orderByDesc('ingresos')
            ->limit(10)
            ->get()
            ->map(fn ($r) => [
                'id_producto' => (int) $r->id_producto,
                'codigo' => $r->codigo,
                'nombre' => $r->nombre,
                'unidades' => (int) $r->unidades,
                'ingresos' => round((float) $r->ingresos, 2),
            ]);

        $ventasPorCategoria = DB::table('detalle_ventas')
            ->join('ventas', 'ventas.id_venta', '=', 'detalle_ventas.id_venta')
            ->join('productos', 'productos.id_producto', '=', 'detalle_ventas.id_producto')
            ->leftJoin('categorias', 'categorias.id_categoria', '=', 'productos.id_categoria')
            ->selectRaw("COALESCE(categorias.nombre, 'Sin categoría') as categoria, SUM(detalle_ventas.cantidad) as unidades, SUM(detalle_ventas.cantidad * detalle_ventas.precio_unitario) as total")
            ->whereDate('ventas.fecha', '>=', $fechaInicio)
            ->whereDate('ventas.fecha', '<=', $fechaFin)
            ->groupBy('categorias.id_categoria', 'categorias.nombre')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($r) => [
                'categoria' => $r->categoria,
                'unidades' => (int) $r->unidades,
                'total' => round((float) $r->total, 2),
            ]);

        $ventasPorVendedor = DB::table('ventas')
            ->leftJoin('usuarios', 'usuarios.id_usuario', '=', 'ventas.id_usuario')
            ->selectRaw("COALESCE(usuarios.id_usuario, 0) as id_usuario, COALESCE(usuarios.nombre, 'Sin asignar') as nombre, COALESCE(usuarios.rol, 'desconocido') as rol, COUNT(*) as num_ventas, SUM(ventas.total) as total")
            ->whereDate('ventas.fecha', '>=', $fechaInicio)
            ->whereDate('ventas.fecha', '<=', $fechaFin)
            ->groupBy('usuarios.id_usuario', 'usuarios.nombre', 'usuarios.rol')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($r) => [
                'id_usuario' => (int) $r->id_usuario,
                'nombre' => $r->nombre,
                'rol' => $r->rol,
                'num_ventas' => (int) $r->num_ventas,
                'total' => round((float) $r->total, 2),
            ]);

        $facturas = Venta::whereDate('fecha', '>=', $fechaInicio)
            ->whereDate('fecha', '<=', $fechaFin)
            ->where('comprobante', 'like', 'FAC-%')
            ->selectRaw('COUNT(*) as cantidad, COALESCE(SUM(total), 0) as total')
            ->first();

        $boletas = Venta::whereDate('fecha', '>=', $fechaInicio)
            ->whereDate('fecha', '<=', $fechaFin)
            ->where(function ($q) {
                $q->where('comprobante', 'not like', 'FAC-%')
                    ->orWhereNull('comprobante');
            })
            ->selectRaw('COUNT(*) as cantidad, COALESCE(SUM(total), 0) as total')
            ->first();

        return response()->json([
            'fecha_inicio' => $fechaInicio,
            'fecha_fin' => $fechaFin,
            'ventas_por_dia' => $ventasPorDia,
            'total_general' => round($totalGeneral, 2),
            'total_ventas' => $totalVentas,
            'ticket_promedio' => $ticketPromedio,
            'unidades_vendidas' => $unidadesVendidas,
            'top_productos' => $topProductos,
            'ventas_por_categoria' => $ventasPorCategoria,
            'ventas_por_vendedor' => $ventasPorVendedor,
            'resumen_comprobantes' => [
                'boletas' => [
                    'cantidad' => (int) ($boletas->cantidad ?? 0),
                    'total' => round((float) ($boletas->total ?? 0), 2),
                ],
                'facturas' => [
                    'cantidad' => (int) ($facturas->cantidad ?? 0),
                    'total' => round((float) ($facturas->total ?? 0), 2),
                ],
            ],
        ]);
    }

    public function exportarExcel(Request $request)
    {
        $fechaInicio = $request->input('fecha_inicio', now()->subDays(30)->toDateString());
        $fechaFin = $request->input('fecha_fin', now()->toDateString());

        $ventas = Venta::with(['usuario:id_usuario,nombre,dni', 'detalles.producto:id_producto,codigo,nombre'])
            ->whereDate('fecha', '>=', $fechaInicio)
            ->whereDate('fecha', '<=', $fechaFin)
            ->orderBy('fecha')
            ->orderBy('id_venta')
            ->get();

        $rows = [];
        $totalRecaudado = 0.0;
        $totalUnidades = 0;

        foreach ($ventas as $venta) {
            $totalVenta = (float) $venta->total;
            $opGravada = round($totalVenta / 1.18, 2);
            $igv = round($totalVenta - $opGravada, 2);
            $tipo = str_starts_with((string) $venta->comprobante, 'FAC-') ? 'Factura' : 'Boleta';
            $totalRecaudado += $totalVenta;

            foreach ($venta->detalles as $detalle) {
                $totalUnidades += (int) $detalle->cantidad;
                $rows[] = [
                    $venta->comprobante,
                    $tipo,
                    optional($venta->fecha)->format('Y-m-d H:i:s'),
                    $venta->usuario->nombre ?? '',
                    $venta->usuario->dni ?? '',
                    $detalle->producto->codigo ?? '',
                    $detalle->producto->nombre ?? '',
                    $detalle->cantidad,
                    number_format((float) $detalle->precio_unitario, 2, '.', ''),
                    number_format((float) $detalle->subtotal, 2, '.', ''),
                    number_format($opGravada, 2, '.', ''),
                    number_format($igv, 2, '.', ''),
                    number_format($totalVenta, 2, '.', ''),
                ];
            }
        }

        if ($ventas->isNotEmpty()) {
            $opGravadaTotal = round($totalRecaudado / 1.18, 2);
            $igvTotal = round($totalRecaudado - $opGravadaTotal, 2);
            $rows[] = [
                'TOTAL PERIODO',
                $ventas->count().' comprobantes',
                "{$fechaInicio} a {$fechaFin}",
                '',
                '',
                '',
                'RESUMEN GENERAL',
                $totalUnidades,
                '',
                number_format($totalRecaudado, 2, '.', ''),
                number_format($opGravadaTotal, 2, '.', ''),
                number_format($igvTotal, 2, '.', ''),
                number_format($totalRecaudado, 2, '.', ''),
            ];
        }

        AuditLogger::log(
            $request->user()->id_usuario,
            'Exportación de ventas',
            "Exportó ventas del {$fechaInicio} al {$fechaFin} (CSV)"
        );

        return CsvSafe::streamCsv(
            'reporte_ventas_'.now()->format('Ymd_His').'.csv',
            ['Comprobante', 'Tipo', 'Fecha', 'Cliente / Usuario', 'DNI', 'Código', 'Producto', 'Cantidad', 'Precio Unit. (S/)', 'Subtotal (S/)', 'Op. Gravada Venta (S/)', 'IGV 18% Venta (S/)', 'Total Venta (S/)'],
            $rows
        );
    }

    public function comprobantePdf(Request $request, Venta $venta)
    {
        $usuario = $request->user();

        if ($usuario->rol === 'cliente' && (int) $venta->id_usuario !== (int) $usuario->id_usuario) {
            return response()->json(['message' => 'No tienes permisos para descargar este comprobante.'], 403);
        }

        $venta->load([
            'usuario:id_usuario,nombre,rol,dni,email',
            'detalles.producto:id_producto,nombre,codigo',
        ]);

        $esFactura = str_starts_with((string) $venta->comprobante, 'FAC-');
        $tipoTitulo = $esFactura ? 'FACTURA DE VENTA ELECTRÓNICA' : 'BOLETA DE VENTA ELECTRÓNICA';
        $comprobante = $venta->comprobante ?: ('BOL-'.str_pad((string) $venta->id_venta, 6, '0', STR_PAD_LEFT));
        $total = (float) $venta->total;
        $opGravada = round($total / 1.18, 2);
        $igv = round($total - $opGravada, 2);

        $cabecera = [
            'Comprobante: '.$comprobante,
            'Fecha de emisión: '.optional($venta->fecha)->format('d/m/Y H:i:s'),
            'Cliente / Usuario: '.($venta->usuario->nombre ?? 'Cliente varios').($venta->usuario?->dni ? ' · DNI '.$venta->usuario->dni : ''),
        ];

        $columnas = [
            ['label' => 'Código', 'width' => 70, 'align' => 'left'],
            ['label' => 'Descripción', 'width' => 245, 'align' => 'left'],
            ['label' => 'Cant.', 'width' => 55, 'align' => 'right'],
            ['label' => 'P. Unit', 'width' => 70, 'align' => 'right'],
            ['label' => 'Subtotal', 'width' => 75, 'align' => 'right'],
        ];

        $filas = $venta->detalles->map(function ($d) {
            return [
                $d->producto->codigo ?? '—',
                $d->producto->nombre ?? 'Producto',
                (string) $d->cantidad,
                'S/ '.number_format((float) $d->precio_unitario, 2, '.', ','),
                'S/ '.number_format((float) $d->subtotal, 2, '.', ','),
            ];
        });

        $totales = [
            'OP. GRAVADA: S/ '.number_format($opGravada, 2, '.', ','),
            'I.G.V. (18%): S/ '.number_format($igv, 2, '.', ','),
            'TOTAL A PAGAR: S/ '.number_format($total, 2, '.', ','),
        ];

        return SimplePdfGenerator::download(
            "comprobante_{$comprobante}.pdf",
            $tipoTitulo,
            $cabecera,
            $columnas,
            $filas,
            $totales
        );
    }

    public function exportarPdf(Request $request)
    {
        $fechaInicio = $request->input('fecha_inicio', now()->subDays(30)->toDateString());
        $fechaFin = $request->input('fecha_fin', now()->toDateString());

        $ventas = Venta::with(['usuario:id_usuario,nombre', 'detalles.producto:id_producto,codigo,nombre'])
            ->whereDate('fecha', '>=', $fechaInicio)
            ->whereDate('fecha', '<=', $fechaFin)
            ->orderBy('fecha')
            ->orderBy('id_venta')
            ->get();

        $filas = [];
        foreach ($ventas as $venta) {
            foreach ($venta->detalles as $detalle) {
                $filas[] = [
                    $venta->comprobante,
                    optional($venta->fecha)->format('d/m/Y H:i'),
                    $venta->usuario->nombre ?? '',
                    $detalle->producto->nombre ?? '',
                    (string) $detalle->cantidad,
                    'S/ '.number_format((float) $detalle->precio_unitario, 2, '.', ','),
                    'S/ '.number_format((float) $detalle->subtotal, 2, '.', ','),
                ];
            }
        }

        $totalGeneral = (float) $ventas->sum('total');
        $opGravada = round($totalGeneral / 1.18, 2);
        $igvTotal = round($totalGeneral - $opGravada, 2);

        AuditLogger::log(
            $request->user()->id_usuario,
            'Exportación de ventas PDF',
            "Exportó ventas del {$fechaInicio} al {$fechaFin} (PDF)"
        );

        return SimplePdfGenerator::download(
            'reporte_ventas_'.now()->format('Ymd_His').'.pdf',
            'REPORTE EJECUTIVO DE VENTAS',
            [
                "Periodo consultado: {$fechaInicio} al {$fechaFin}",
                'Generado por: '.($request->user()->nombre ?? 'Sistema').'  |  Comprobantes: '.$ventas->count(),
            ],
            [
                ['label' => 'Comprobante', 'width' => 75, 'align' => 'left'],
                ['label' => 'Fecha', 'width' => 72, 'align' => 'left'],
                ['label' => 'Usuario', 'width' => 88, 'align' => 'left'],
                ['label' => 'Producto', 'width' => 140, 'align' => 'left'],
                ['label' => 'Cant.', 'width' => 35, 'align' => 'right'],
                ['label' => 'P. Unit', 'width' => 50, 'align' => 'right'],
                ['label' => 'Subtotal', 'width' => 55, 'align' => 'right'],
            ],
            $filas,
            [
                'Comprobantes emitidos: '.$ventas->count(),
                'OP. GRAVADA TOTAL: S/ '.number_format($opGravada, 2, '.', ','),
                'I.G.V. (18%) TOTAL: S/ '.number_format($igvTotal, 2, '.', ','),
                'TOTAL RECAUDADO: S/ '.number_format($totalGeneral, 2, '.', ','),
            ]
        );
    }
}
