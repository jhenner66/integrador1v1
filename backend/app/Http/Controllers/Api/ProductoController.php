<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Services\AlertaStockService;
use App\Services\AuditLogger;
use App\Support\CsvSafe;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ProductoController extends Controller
{
    public function __construct(private AlertaStockService $alertaStockService)
    {
    }

    public function index(Request $request)
    {
        $usuario = $request->user();
        $puedeVerInactivos = $usuario && in_array($usuario->rol, ['administrador', 'almacen'], true);

        $query = Producto::with('categoria');

        if ($puedeVerInactivos && $request->input('estado') === 'inactivo') {
            $query->where('activo', false);
        } elseif ($puedeVerInactivos && ($request->boolean('incluir_inactivos') || $request->input('estado') === 'todos')) {
            // Incluye activos e inactivos
        } else {
            $query->where('activo', true);
        }

        if ($request->filled('buscar')) {
            $texto = trim((string) $request->buscar);
            $query->where(function ($q) use ($texto) {
                $q->where('nombre', 'like', "%{$texto}%")
                    ->orWhere('codigo', 'like', "%{$texto}%")
                    ->orWhere('codigo_barras', 'like', "%{$texto}%");
            });
        }

        if ($request->filled('id_categoria')) {
            $query->where('id_categoria', $request->id_categoria);
        }

        if ($request->boolean('solo_stock_bajo')) {
            $query->stockBajo();
        }

        if ($request->boolean('proximos_vencer')) {
            $query->proximosAVencer(30);
        }

        match ($request->input('orden')) {
            'nombre_desc' => $query->orderByDesc('nombre'),
            'precio_asc' => $query->orderBy('precio'),
            'precio_desc' => $query->orderByDesc('precio'),
            'stock_asc' => $query->orderBy('stock'),
            default => $query->orderBy('nombre'),
        };

        $perPage = max(1, min(200, $request->integer('per_page', 20)));

        return response()->json($query->paginate($perPage));
    }

    public function show(Request $request, Producto $producto)
    {
        $usuario = $request->user();
        $esGestion = $usuario && in_array($usuario->rol, ['administrador', 'almacen'], true);

        if (!$esGestion && !$producto->activo) {
            return response()->json(['message' => 'Producto no encontrado.'], 404);
        }

        $producto->load('categoria');

        if ($esGestion) {
            $producto->load([
                'movimientos' => fn ($q) => $q->with('usuario:id_usuario,nombre,rol')
                    ->orderByDesc('fecha')
                    ->orderByDesc('id_movimiento')
                    ->limit(10),
            ]);
        }

        return response()->json($producto);
    }

    public function buscarPorCodigoBarras(string $codigoBarras)
    {
        $texto = trim($codigoBarras);

        $producto = Producto::with('categoria')
            ->where('activo', true)
            ->where(function ($q) use ($texto) {
                $q->where('codigo_barras', $texto)
                    ->orWhere('codigo', $texto);
            })
            ->first();

        if (!$producto) {
            $producto = Producto::with('categoria')
                ->where('activo', true)
                ->where(function ($q) use ($texto) {
                    $q->where('codigo_barras', 'like', "%{$texto}%")
                        ->orWhere('codigo', 'like', "%{$texto}%")
                        ->orWhere('nombre', 'like', "%{$texto}%");
                })
                ->first();
        }

        if (!$producto) {
            return response()->json(['message' => 'Producto no encontrado.'], 404);
        }

        return response()->json($producto);
    }

    public function store(Request $request)
    {
        $input = $this->normalizarCamposOpcionales($request->all());

        $validator = Validator::make($input, [
            'id_categoria' => 'required|exists:categorias,id_categoria',
            'codigo' => 'required|string|max:50|unique:productos,codigo',
            'codigo_barras' => 'nullable|string|max:50|unique:productos,codigo_barras',
            'nombre' => 'required|string|max:150',
            'descripcion' => 'nullable|string|max:255',
            'imagen_url' => 'nullable|url|max:500',
            'precio' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'stock_minimo' => 'required|integer|min:0',
            'fecha_vencimiento' => 'nullable|date',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $datos = $validator->validated();
        $datos['activo'] = true;

        $producto = DB::transaction(function () use ($datos, $request) {
            $producto = Producto::create($datos);

            if ($producto->stock > 0) {
                MovimientoInventario::create([
                    'id_producto' => $producto->id_producto,
                    'id_usuario' => $request->user()->id_usuario,
                    'tipo_movimiento' => 'entrada',
                    'cantidad' => $producto->stock,
                    'motivo' => 'Creación de nuevo producto (Registro inicial)',
                    'referencia_tipo' => 'creacion',
                    'referencia_id' => $producto->id_producto,
                    'fecha' => now(),
                ]);
            }

            $this->alertaStockService->evaluar($producto);

            AuditLogger::log(
                $request->user()->id_usuario,
                'Creación de producto',
                "Producto {$producto->codigo} - {$producto->nombre} (stock inicial: {$producto->stock})"
            );

            return $producto;
        });

        return response()->json($producto->load('categoria'), 201);
    }

    public function update(Request $request, Producto $producto)
    {
        $input = $this->normalizarCamposOpcionales($request->all());

        $validator = Validator::make($input, [
            'id_categoria' => 'sometimes|required|exists:categorias,id_categoria',
            'codigo' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                Rule::unique('productos', 'codigo')->ignore($producto->id_producto, 'id_producto'),
            ],
            'codigo_barras' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('productos', 'codigo_barras')->ignore($producto->id_producto, 'id_producto'),
            ],
            'nombre' => 'sometimes|required|string|max:150',
            'descripcion' => 'nullable|string|max:255',
            'imagen_url' => 'nullable|url|max:500',
            'precio' => 'sometimes|required|numeric|min:0',
            'stock' => 'sometimes|required|integer|min:0',
            'stock_minimo' => 'sometimes|required|integer|min:0',
            'fecha_vencimiento' => 'nullable|date',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $datos = $validator->validated();

        $productoActualizado = DB::transaction(function () use ($producto, $datos, $request) {
            $productoLocked = Producto::whereKey($producto->id_producto)->lockForUpdate()->firstOrFail();
            $stockAnterior = (int) $productoLocked->stock;

            $productoLocked->update($datos);

            $nuevoStock = (int) $productoLocked->stock;
            $delta = $nuevoStock - $stockAnterior;

            if ($delta !== 0) {
                MovimientoInventario::create([
                    'id_producto' => $productoLocked->id_producto,
                    'id_usuario' => $request->user()->id_usuario,
                    'tipo_movimiento' => $delta > 0 ? 'entrada' : 'salida',
                    'cantidad' => abs($delta),
                    'motivo' => 'Actualización directa de stock en ficha',
                    'referencia_tipo' => 'ajuste',
                    'referencia_id' => $productoLocked->id_producto,
                    'fecha' => now(),
                ]);
            }

            $this->alertaStockService->evaluar($productoLocked);

            AuditLogger::log(
                $request->user()->id_usuario,
                'Edición de producto',
                "Producto {$productoLocked->codigo} - {$productoLocked->nombre} actualizado"
            );

            return $productoLocked->fresh()->load('categoria');
        });

        return response()->json($productoActualizado);
    }

    public function destroy(Request $request, Producto $producto)
    {
        $resultado = DB::transaction(function () use ($producto, $request) {
            $productoLocked = Producto::whereKey($producto->id_producto)->lockForUpdate()->firstOrFail();

            if (!$productoLocked->activo) {
                return false;
            }

            if ($productoLocked->stock > 0) {
                MovimientoInventario::create([
                    'id_producto' => $productoLocked->id_producto,
                    'id_usuario' => $request->user()->id_usuario,
                    'tipo_movimiento' => 'salida',
                    'cantidad' => $productoLocked->stock,
                    'motivo' => 'Producto dado de baja ('.$productoLocked->nombre.')',
                    'referencia_tipo' => 'eliminacion',
                    'referencia_id' => $productoLocked->id_producto,
                    'fecha' => now(),
                ]);
            }

            $productoLocked->update(['activo' => false]);
            $this->alertaStockService->evaluar($productoLocked);

            AuditLogger::log(
                $request->user()->id_usuario,
                'Baja de producto',
                "Producto {$productoLocked->codigo} - {$productoLocked->nombre} dado de baja"
            );

            return true;
        });

        if (!$resultado) {
            return response()->json(['message' => 'El producto ya se encuentra dado de baja.'], 422);
        }

        return response()->json(['message' => 'Producto dado de baja correctamente.']);
    }

    public function reactivar(Request $request, Producto $producto)
    {
        $reactivado = DB::transaction(function () use ($producto, $request) {
            $productoLocked = Producto::whereKey($producto->id_producto)->lockForUpdate()->firstOrFail();

            if ($productoLocked->activo) {
                return null;
            }

            $productoLocked->update(['activo' => true]);
            $this->alertaStockService->evaluar($productoLocked);

            AuditLogger::log(
                $request->user()->id_usuario,
                'Reactivación de producto',
                "Producto {$productoLocked->codigo} - {$productoLocked->nombre} reactivado"
            );

            return $productoLocked->fresh()->load('categoria');
        });

        if (!$reactivado) {
            return response()->json(['message' => 'El producto ya se encuentra activo.'], 422);
        }

        return response()->json($reactivado);
    }

    public function registrarMovimiento(Request $request, Producto $producto)
    {
        $validator = Validator::make($request->all(), [
            'tipo_movimiento' => 'required|in:entrada,salida',
            'cantidad' => 'required|integer|min:1',
            'motivo' => 'nullable|string|max:150',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $resultado = DB::transaction(function () use ($request, $producto) {
            $productoLocked = Producto::whereKey($producto->id_producto)->lockForUpdate()->firstOrFail();

            if (!$productoLocked->activo) {
                return ['error' => 'No se pueden registrar movimientos en un producto dado de baja.'];
            }

            if ($request->tipo_movimiento === 'salida' && $productoLocked->stock < $request->integer('cantidad')) {
                return ['error' => 'Stock insuficiente para la salida solicitada.'];
            }

            $cantidad = $request->integer('cantidad');

            $movimiento = MovimientoInventario::create([
                'id_producto' => $productoLocked->id_producto,
                'id_usuario' => $request->user()->id_usuario,
                'tipo_movimiento' => $request->tipo_movimiento,
                'cantidad' => $cantidad,
                'motivo' => $request->motivo,
                'referencia_tipo' => 'ajuste',
                'referencia_id' => $productoLocked->id_producto,
                'fecha' => now(),
            ]);

            $productoLocked->stock += $request->tipo_movimiento === 'entrada' ? $cantidad : -$cantidad;
            $productoLocked->save();

            $this->alertaStockService->evaluar($productoLocked);

            AuditLogger::log(
                $request->user()->id_usuario,
                'Ajuste de stock',
                "{$request->tipo_movimiento} de {$cantidad} un. en {$productoLocked->nombre} ({$request->motivo})"
            );

            return [
                'movimiento' => $movimiento->load(['producto:id_producto,nombre,codigo', 'usuario:id_usuario,nombre,rol']),
                'producto' => $productoLocked->fresh()->load('categoria'),
            ];
        });

        if (isset($resultado['error'])) {
            return response()->json(['message' => $resultado['error']], 422);
        }

        return response()->json($resultado, 201);
    }

    public function historialMovimientos(Request $request)
    {
        $perPage = max(1, min(200, $request->integer('per_page', 100)));

        return response()->json(
            $this->construirQueryMovimientos($request)->paginate($perPage)
        );
    }

    public function exportarMovimientos(Request $request)
    {
        $movimientos = $this->construirQueryMovimientos($request)->get();

        $rows = $movimientos->map(function (MovimientoInventario $m) {
            return [
                optional($m->fecha ?? $m->created_at)->format('Y-m-d H:i:s'),
                $m->producto->codigo ?? '',
                $m->producto->nombre ?? 'Producto eliminado',
                ucfirst($m->tipo_movimiento),
                $m->cantidad,
                $m->motivo ?? '',
                $m->referencia_tipo ?? '',
                $m->usuario->nombre ?? '',
            ];
        });

        AuditLogger::log(
            $request->user()->id_usuario,
            'Exportación kardex',
            'Exportó historial de movimientos de inventario (CSV)'
        );

        return CsvSafe::streamCsv(
            'kardex_movimientos_'.now()->format('Ymd_His').'.csv',
            ['Fecha', 'Código', 'Producto', 'Tipo', 'Cantidad', 'Motivo', 'Referencia', 'Responsable'],
            $rows
        );
    }

    private function construirQueryMovimientos(Request $request)
    {
        $query = MovimientoInventario::with([
            'producto:id_producto,nombre,codigo',
            'usuario:id_usuario,nombre,rol',
        ]);

        if ($request->filled('id_producto')) {
            $query->where('id_producto', $request->id_producto);
        }

        if ($request->filled('tipo_movimiento')) {
            $query->where('tipo_movimiento', $request->tipo_movimiento);
        }

        if ($request->filled('referencia_tipo')) {
            $query->where('referencia_tipo', $request->referencia_tipo);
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
                $q->where('motivo', 'like', "%{$texto}%")
                    ->orWhereHas('producto', function ($qp) use ($texto) {
                        $qp->where('nombre', 'like', "%{$texto}%")
                            ->orWhere('codigo', 'like', "%{$texto}%");
                    });
            });
        }

        return $query->orderByDesc('fecha')->orderByDesc('id_movimiento');
    }

    private function normalizarCamposOpcionales(array $input): array
    {
        foreach (['codigo_barras', 'descripcion', 'imagen_url', 'fecha_vencimiento'] as $campo) {
            if (array_key_exists($campo, $input) && trim((string) $input[$campo]) === '') {
                $input[$campo] = null;
            }
        }

        return $input;
    }
}
