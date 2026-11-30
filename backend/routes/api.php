<?php

use App\Http\Controllers\Api\AlertaController;
use App\Http\Controllers\Api\AuditoriaController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoriaController;
use App\Http\Controllers\Api\ConsultaDocumentoController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\PedidoController;
use App\Http\Controllers\Api\ProductoController;
use App\Http\Controllers\Api\ProveedorController;
use App\Http\Controllers\Api\ReporteController;
use App\Http\Controllers\Api\UsuarioController;
use App\Http\Controllers\Api\VentaController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - D' Todo Minimarket
|--------------------------------------------------------------------------
*/

// ==========================================
// --- PÚBLICO (No requieren token) ---
// ==========================================
Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'app' => "D' Todo API",
        'timestamp' => now()->toIso8601String(),
    ]);
});

Route::get('/seguridad/captcha', [AuthController::class, 'generarCaptcha'])->middleware('throttle:60,1');
Route::post('/seguridad/registrar-evento', [AuthController::class, 'registrarEventoSeguridadCliente'])->middleware('throttle:30,1');
Route::post('/seguridad/desbloquear-cuenta', [AuthController::class, 'desbloquearRestablecerCuenta'])->middleware('throttle:auth-register');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:auth-login');
Route::post('/login-cliente', [AuthController::class, 'loginCliente'])->middleware('throttle:auth-login');
Route::post('/registro-cliente', [AuthController::class, 'registroCliente'])->middleware('throttle:auth-register');
Route::get('/consultas/documento/{numero}', [ConsultaDocumentoController::class, 'consultar'])->middleware('throttle:30,1');

// ==========================================
// --- AUTENTICADO (Sanctum + usuario activo + rate limit) ---
// ==========================================
Route::middleware(['auth:sanctum', 'activo', 'throttle:api'])->group(function () {

    // Sesión y perfil propio
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/sesion/renovar', [AuthController::class, 'renovarSesion']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::put('/me', [AuthController::class, 'actualizarPerfil']);
    Route::put('/me/password', [AuthController::class, 'cambiarPassword']);

    // Lectura general de catálogo (todos los roles autenticados)
    Route::get('/categorias', [CategoriaController::class, 'index']);
    Route::get('/categorias/{categoria}', [CategoriaController::class, 'show']);

    Route::get('/productos', [ProductoController::class, 'index']);
    Route::get('/productos/codigo-barras/{codigoBarras}', [ProductoController::class, 'buscarPorCodigoBarras']);
    Route::get('/productos/{producto}', [ProductoController::class, 'show']);

    // Ventas y compras del cliente autenticado
    Route::post('/ventas', [VentaController::class, 'store']);
    Route::get('/mis-compras', [VentaController::class, 'misCompras']);

    // Ventas / POS y reportes de recaudación (administrador y vendedor)
    Route::middleware('rol:administrador,vendedor')->group(function () {
        Route::get('/ventas', [VentaController::class, 'index']);
        Route::get('/ventas/reporte', [VentaController::class, 'reporte']);
        Route::get('/ventas/exportar/excel', [VentaController::class, 'exportarExcel']);
        Route::get('/ventas/exportar/pdf', [VentaController::class, 'exportarPdf']);
    });

    // Ver o descargar comprobante específico (staff ve cualquiera; cliente solo los propios)
    Route::get('/ventas/{venta}/pdf', [VentaController::class, 'comprobantePdf']);
    Route::get('/ventas/{venta}', [VentaController::class, 'show']);

    // Gestión de almacén, inventario, proveedores, pedidos y alertas (administrador y almacén)
    Route::middleware('rol:administrador,almacen')->group(function () {
        Route::post('/categorias', [CategoriaController::class, 'store']);
        Route::put('/categorias/{categoria}', [CategoriaController::class, 'update']);

        Route::get('/proveedores', [ProveedorController::class, 'index']);
        Route::get('/proveedores/{proveedor}', [ProveedorController::class, 'show']);
        Route::post('/proveedores', [ProveedorController::class, 'store']);
        Route::put('/proveedores/{proveedor}', [ProveedorController::class, 'update']);

        Route::post('/productos', [ProductoController::class, 'store']);
        Route::put('/productos/{producto}', [ProductoController::class, 'update']);
        Route::patch('/productos/{producto}/reactivar', [ProductoController::class, 'reactivar']);
        Route::post('/productos/{producto}/movimiento', [ProductoController::class, 'registrarMovimiento']);

        Route::get('/movimientos', [ProductoController::class, 'historialMovimientos']);
        Route::get('/movimientos/exportar', [ProductoController::class, 'exportarMovimientos']);

        Route::get('/pedidos', [PedidoController::class, 'index']);
        Route::get('/pedidos/exportar', [PedidoController::class, 'exportarExcel']);
        Route::get('/pedidos/{pedido}/pdf', [PedidoController::class, 'ordenPdf']);
        Route::get('/pedidos/{pedido}', [PedidoController::class, 'show']);
        Route::post('/pedidos', [PedidoController::class, 'store']);
        Route::patch('/pedidos/{pedido}/estado', [PedidoController::class, 'actualizarEstado']);

        Route::get('/alertas', [AlertaController::class, 'index']);
        Route::get('/alertas/resumen', [AlertaController::class, 'resumen']);
        Route::patch('/alertas/atender-todas', [AlertaController::class, 'marcarTodasAtendidas']);
        Route::patch('/alertas/{alerta}/atender', [AlertaController::class, 'marcarAtendida']);
        Route::post('/alertas/sincronizar', [AlertaController::class, 'sincronizar']);

        Route::get('/reportes/inventario', [ReporteController::class, 'inventario']);
        Route::get('/reportes/inventario/exportar', [ReporteController::class, 'exportarInventario']);
        Route::get('/reportes/inventario/exportar/pdf', [ReporteController::class, 'exportarInventarioPdf']);
    });

    // Administración exclusiva
    Route::middleware('rol:administrador')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index']);

        Route::delete('/categorias/{categoria}', [CategoriaController::class, 'destroy']);
        Route::delete('/proveedores/{proveedor}', [ProveedorController::class, 'destroy']);
        Route::delete('/productos/{producto}', [ProductoController::class, 'destroy']);

        Route::apiResource('usuarios', UsuarioController::class);
        Route::get('/auditoria/seguridad', [AuditoriaController::class, 'seguridad']);
        Route::get('/auditoria', [AuditoriaController::class, 'index']);
        Route::get('/reportes/resumen', [ReporteController::class, 'resumenEjecutivo']);
    });
});
