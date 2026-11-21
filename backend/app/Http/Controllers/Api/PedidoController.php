<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DetallePedido;
use App\Models\MovimientoInventario;
use App\Models\Pedido;
use App\Models\Producto;
use App\Services\AlertaStockService;
use App\Services\AuditLogger;
use App\Support\CsvSafe;
use App\Support\SimplePdfGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class PedidoController extends Controller
{
    public function __construct(private AlertaStockService $alertaStockService)
    {
    }

    public function index(Request $request)
    {
        $query = $this->construirQuery($request);
        $perPage = max(1, min(200, $request->integer('per_page', 15)));

        $pedidos = $query->orderByDesc('fecha')->orderByDesc('id_pedido')->paginate($perPage);

        $resumen = Pedido::selectRaw('estado, COUNT(*) as total')
            ->groupBy('estado')
            ->pluck('total', 'estado');

        return response()->json([
            'pedidos' => $pedidos,
            'resumen_estados' => [
                'pendientes' => (int) ($resumen['pendiente'] ?? 0),
                'en_camino' => (int) ($resumen['en_camino'] ?? 0),
                'recibidos' => (int) ($resumen['recibido'] ?? 0),
                'cancelados' => (int) ($resumen['cancelado'] ?? 0),
            ],
        ]);
    }

    public function show(Pedido $pedido)
    {
        return response()->json(
            $pedido->load([
                'proveedor',
                'usuario:id_usuario,nombre,rol',
                'detalles.producto:id_producto,codigo,nombre,stock',
            ])
        );
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id_proveedor' => 'required|exists:proveedores,id_proveedor',
            'fecha' => 'required|date',
            'fecha_estimada_entrega' => 'nullable|date|after_or_equal:fecha',
            'detalles' => 'required|array|min:1',
            'detalles.*.id_producto' => 'required|exists:productos,id_producto',
            'detalles.*.cantidad' => 'required|integer|min:1',
            'detalles.*.precio_unitario' => 'required|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $pedido = DB::transaction(function () use ($request) {
            $total = collect($request->detalles)
                ->sum(fn ($d) => (int) $d['cantidad'] * (float) $d['precio_unitario']);

            $pedido = Pedido::create([
                'id_proveedor' => $request->id_proveedor,
                'id_usuario' => $request->user()->id_usuario,
                'fecha' => $request->fecha,
                'fecha_estimada_entrega' => $request->fecha_estimada_entrega,
                'estado' => 'pendiente',
                'total' => round($total, 2),
            ]);

            foreach ($request->detalles as $detalle) {
                DetallePedido::create([
                    'id_pedido' => $pedido->id_pedido,
                    'id_producto' => $detalle['id_producto'],
                    'cantidad' => $detalle['cantidad'],
                    'precio_unitario' => $detalle['precio_unitario'],
                ]);
            }

            AuditLogger::log(
                $request->user()->id_usuario,
                'Creación de pedido',
                'Pedido OC-'.str_pad((string) $pedido->id_pedido, 4, '0', STR_PAD_LEFT).' por S/ '.number_format((float) $pedido->total, 2)
            );

            return $pedido;
        });

        return response()->json(
            $pedido->load(['proveedor', 'usuario:id_usuario,nombre,rol', 'detalles.producto:id_producto,codigo,nombre']),
            201
        );
    }

    public function actualizarEstado(Request $request, Pedido $pedido)
    {
        $validator = Validator::make($request->all(), [
            'estado' => 'required|in:pendiente,en_camino,recibido,cancelado',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $nuevoEstado = $request->estado;

        $resultado = DB::transaction(function () use ($pedido, $nuevoEstado, $request) {
            $pedidoLocked = Pedido::with('detalles')->whereKey($pedido->id_pedido)->lockForUpdate()->firstOrFail();
            $estadoAnterior = $pedidoLocked->estado;

            if ($estadoAnterior === $nuevoEstado) {
                return ['pedido' => $pedidoLocked];
            }

            if (in_array($estadoAnterior, ['recibido', 'cancelado'], true)) {
                return ['error' => 'No se puede modificar un pedido que ya se encuentra en estado final.'];
            }

            if ($estadoAnterior === 'en_camino' && $nuevoEstado === 'pendiente') {
                return ['error' => 'Un pedido en camino no puede regresar a estado pendiente.'];
            }

            $pedidoLocked->update(['estado' => $nuevoEstado]);

            if ($nuevoEstado === 'recibido') {
                foreach ($pedidoLocked->detalles as $detalle) {
                    $producto = Producto::whereKey($detalle->id_producto)->lockForUpdate()->first();
                    if (!$producto) {
                        continue;
                    }

                    $producto->stock += $detalle->cantidad;
                    $producto->save();

                    MovimientoInventario::create([
                        'id_producto' => $producto->id_producto,
                        'id_usuario' => $request->user()->id_usuario,
                        'tipo_movimiento' => 'entrada',
                        'cantidad' => $detalle->cantidad,
                        'motivo' => 'Recepción de pedido #'.$pedidoLocked->id_pedido,
                        'referencia_tipo' => 'pedido',
                        'referencia_id' => $pedidoLocked->id_pedido,
                        'fecha' => now(),
                    ]);

                    $this->alertaStockService->evaluar($producto);
                }
            }

            AuditLogger::log(
                $request->user()->id_usuario,
                'Cambio de estado de pedido',
                'Pedido OC-'.str_pad((string) $pedidoLocked->id_pedido, 4, '0', STR_PAD_LEFT).": {$estadoAnterior} -> {$nuevoEstado}"
            );

            return ['pedido' => $pedidoLocked->fresh()];
        });

        if (isset($resultado['error'])) {
            return response()->json(['message' => $resultado['error']], 422);
        }

        return response()->json(
            $resultado['pedido']->load(['proveedor', 'usuario:id_usuario,nombre,rol', 'detalles.producto:id_producto,codigo,nombre'])
        );
    }

    public function exportarExcel(Request $request)
    {
        $pedidos = $this->construirQuery($request)
            ->orderByDesc('fecha')
            ->orderByDesc('id_pedido')
            ->get();

        $rows = $pedidos->map(function (Pedido $p) {
            return [
                'OC-'.str_pad((string) $p->id_pedido, 4, '0', STR_PAD_LEFT),
                optional($p->fecha)->format('Y-m-d'),
                optional($p->fecha_estimada_entrega)->format('Y-m-d') ?? '',
                $p->proveedor->nombre ?? '',
                ucfirst(str_replace('_', ' ', $p->estado)),
                $p->detalles_count ?? 0,
                number_format((float) $p->total, 2, '.', ''),
                $p->usuario->nombre ?? '',
            ];
        });

        AuditLogger::log(
            $request->user()->id_usuario,
            'Exportación de pedidos',
            'Exportó listado de pedidos a proveedores (CSV)'
        );

        return CsvSafe::streamCsv(
            'reporte_pedidos_'.now()->format('Ymd_His').'.csv',
            ['Orden', 'Fecha', 'Entrega Estimada', 'Proveedor', 'Estado', 'Ítems', 'Total (S/)', 'Responsable'],
            $rows
        );
    }

    public function ordenPdf(Request $request, Pedido $pedido)
    {
        $pedido->load([
            'proveedor',
            'usuario:id_usuario,nombre,rol',
            'detalles.producto:id_producto,codigo,nombre',
        ]);

        $codigoOrden = 'OC-'.str_pad((string) $pedido->id_pedido, 4, '0', STR_PAD_LEFT);
        $totalUnidades = (int) $pedido->detalles->sum('cantidad');

        $cabecera = [
            'Orden de Compra: '.$codigoOrden.' · Estado: '.ucfirst(str_replace('_', ' ', $pedido->estado)),
            'Proveedor: '.($pedido->proveedor->nombre ?? 'Proveedor').($pedido->proveedor?->telefono ? ' · Tel: '.$pedido->proveedor->telefono : ''),
            'Fecha pedido: '.optional($pedido->fecha)->format('d/m/Y').' · Entrega estimada: '.($pedido->fecha_estimada_entrega ? $pedido->fecha_estimada_entrega->format('d/m/Y') : 'No definida'),
        ];

        $columnas = [
            ['label' => 'Código', 'width' => 75, 'align' => 'left'],
            ['label' => 'Producto', 'width' => 240, 'align' => 'left'],
            ['label' => 'Cant.', 'width' => 55, 'align' => 'right'],
            ['label' => 'P. Unit', 'width' => 70, 'align' => 'right'],
            ['label' => 'Subtotal', 'width' => 75, 'align' => 'right'],
        ];

        $filas = $pedido->detalles->map(function ($d) {
            return [
                $d->producto->codigo ?? '—',
                $d->producto->nombre ?? 'Producto',
                (string) $d->cantidad,
                'S/ '.number_format((float) $d->precio_unitario, 2, '.', ','),
                'S/ '.number_format((float) $d->subtotal, 2, '.', ','),
            ];
        });

        return SimplePdfGenerator::download(
            "orden_{$codigoOrden}.pdf",
            "ORDEN DE COMPRA {$codigoOrden}",
            $cabecera,
            $columnas,
            $filas,
            [
                'Unidades solicitadas: '.$totalUnidades.' un.',
                'TOTAL ORDEN: S/ '.number_format((float) $pedido->total, 2, '.', ','),
            ]
        );
    }

    private function construirQuery(Request $request)
    {
        $query = Pedido::with(['proveedor', 'usuario:id_usuario,nombre,rol'])
            ->withCount('detalles');

        if ($request->filled('estado')) {
            $query->where('estado', $request->estado);
        }

        if ($request->filled('id_proveedor')) {
            $query->where('id_proveedor', $request->id_proveedor);
        }

        if ($request->filled('fecha_inicio')) {
            $query->whereDate('fecha', '>=', $request->fecha_inicio);
        }

        if ($request->filled('fecha_fin')) {
            $query->whereDate('fecha', '<=', $request->fecha_fin);
        }

        if ($request->filled('buscar')) {
            $texto = trim((string) $request->buscar);
            $numero = ltrim(preg_replace('/[^0-9]/', '', $texto), '0');

            $query->where(function ($q) use ($texto, $numero) {
                $q->whereHas('proveedor', fn ($qp) => $qp->where('nombre', 'like', "%{$texto}%"));
                if ($numero !== '') {
                    $q->orWhere('id_pedido', (int) $numero);
                }
            });
        }

        return $query;
    }
}
