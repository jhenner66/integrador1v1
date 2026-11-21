<?php

namespace Tests\Feature;

use App\Models\Alerta;
use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PedidoVentaReporteTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $admin;
    private Usuario $cliente1;
    private Usuario $cliente2;
    private Categoria $categoria;
    private Proveedor $proveedor;
    private Producto $producto;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Usuario::create([
            'nombre' => 'Admin Store',
            'email' => 'admin@dtodo.com',
            'password' => Hash::make('Admin1234'),
            'rol' => 'administrador',
            'activo' => true,
        ]);

        $this->cliente1 = Usuario::create([
            'nombre' => '=MALICIOSO',
            'email' => '70000001@cliente.dtodo.com',
            'password' => Hash::make('r1'),
            'rol' => 'cliente',
            'dni' => '70000001',
            'activo' => true,
        ]);

        $this->cliente2 = Usuario::create([
            'nombre' => 'Cliente Dos',
            'email' => '70000002@cliente.dtodo.com',
            'password' => Hash::make('r2'),
            'rol' => 'cliente',
            'dni' => '70000002',
            'activo' => true,
        ]);

        $this->categoria = Categoria::create(['nombre' => 'Bebidas']);
        $this->proveedor = Proveedor::create(['nombre' => 'Distribuidora Sur']);
        $this->producto = Producto::create([
            'id_categoria' => $this->categoria->id_categoria,
            'codigo' => 'BEB-100',
            'nombre' => 'Gaseosa 1.5L',
            'precio' => 6.00,
            'stock' => 5,
            'stock_minimo' => 5,
            'fecha_vencimiento' => now()->addDays(15)->toDateString(),
            'activo' => true,
        ]);
    }

    public function test_order_lifecycle_adds_stock_once_and_blocks_final_transitions(): void
    {
        $token = $this->admin->createToken('adm')->plainTextToken;
        $headers = ['Authorization' => 'Bearer '.$token];

        Alerta::create([
            'id_producto' => $this->producto->id_producto,
            'tipo' => 'stock_bajo',
            'mensaje' => 'Stock bajo inicial',
            'atendida' => false,
        ]);

        $resPedido = $this->withHeaders($headers)->postJson('/api/pedidos', [
            'id_proveedor' => $this->proveedor->id_proveedor,
            'fecha' => now()->toDateString(),
            'fecha_estimada_entrega' => now()->addDays(2)->toDateString(),
            'detalles' => [
                ['id_producto' => $this->producto->id_producto, 'cantidad' => 10, 'precio_unitario' => 4.00],
            ],
        ]);
        $resPedido->assertStatus(201);
        $pedidoId = $resPedido->json('id_pedido');

        $this->withHeaders($headers)->patchJson("/api/pedidos/{$pedidoId}/estado", ['estado' => 'en_camino'])
            ->assertStatus(200);

        // No puede regresar a pendiente
        $this->withHeaders($headers)->patchJson("/api/pedidos/{$pedidoId}/estado", ['estado' => 'pendiente'])
            ->assertStatus(422);

        // Recibir suma stock y resuelve alerta
        $this->withHeaders($headers)->patchJson("/api/pedidos/{$pedidoId}/estado", ['estado' => 'recibido'])
            ->assertStatus(200);

        $this->assertEquals(15, Producto::find($this->producto->id_producto)->stock);
        $this->assertTrue((bool) Alerta::where('id_producto', $this->producto->id_producto)->first()->atendida);

        // No se puede cancelar ni volver a cambiar luego de recibido
        $this->withHeaders($headers)->patchJson("/api/pedidos/{$pedidoId}/estado", ['estado' => 'cancelado'])
            ->assertStatus(422);
    }

    public function test_sale_consolidates_duplicate_items_and_enforces_owner_on_receipts(): void
    {
        $tokenCli1 = $this->cliente1->createToken('c1')->plainTextToken;
        $tokenCli2 = $this->cliente2->createToken('c2')->plainTextToken;
        $tokenAdm = $this->admin->createToken('adm')->plainTextToken;

        // Producto tiene stock 5. Intentar 3 + 3 del mismo ID en un payload debe fallar con 422!
        $this->withHeader('Authorization', 'Bearer '.$tokenCli1)
            ->postJson('/api/ventas', [
                'tipo_comprobante' => 'boleta',
                'detalles' => [
                    ['id_producto' => $this->producto->id_producto, 'cantidad' => 3],
                    ['id_producto' => $this->producto->id_producto, 'cantidad' => 3],
                ],
            ])->assertStatus(422);

        $this->assertEquals(5, Producto::find($this->producto->id_producto)->stock);

        // Venta válida (2 unidades) con factura
        $resVenta = $this->withHeader('Authorization', 'Bearer '.$tokenCli1)
            ->postJson('/api/ventas', [
                'tipo_comprobante' => 'factura',
                'detalles' => [
                    ['id_producto' => $this->producto->id_producto, 'cantidad' => 2],
                ],
            ]);
        $resVenta->assertStatus(201);
        $ventaId = $resVenta->json('id_venta');
        $this->assertStringStartsWith('FAC-', $resVenta->json('comprobante'));
        $this->assertEquals(3, Producto::find($this->producto->id_producto)->stock);

        // Mis compras y aislamiento entre clientes
        $this->withHeader('Authorization', 'Bearer '.$tokenCli1)
            ->getJson('/api/mis-compras')
            ->assertStatus(200)
            ->assertJsonPath('total', 1);

        $this->withHeader('Authorization', 'Bearer '.$tokenCli1)
            ->getJson("/api/ventas/{$ventaId}")
            ->assertStatus(200);

        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$tokenCli2)
            ->getJson("/api/ventas/{$ventaId}")
            ->assertStatus(403);

        // Reportes y exportaciones CSV seguras
        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$tokenAdm)
            ->getJson('/api/dashboard')
            ->assertStatus(200)
            ->assertJsonStructure(['ventas_hoy', 'ventas_del_mes', 'ventas_ultimos_7_dias', 'rotacion_inventario_top5', 'valor_inventario']);

        $this->withHeader('Authorization', 'Bearer '.$tokenAdm)
            ->getJson('/api/ventas/reporte')
            ->assertStatus(200)
            ->assertJsonStructure(['total_general', 'total_ventas', 'ticket_promedio', 'top_productos', 'ventas_por_categoria', 'ventas_por_vendedor', 'resumen_comprobantes']);

        $this->withHeader('Authorization', 'Bearer '.$tokenAdm)
            ->getJson('/api/reportes/inventario')
            ->assertStatus(200)
            ->assertJsonStructure(['kpis', 'por_categoria', 'productos']);

        $this->withHeader('Authorization', 'Bearer '.$tokenAdm)
            ->getJson('/api/reportes/resumen')
            ->assertStatus(200)
            ->assertJsonStructure(['ventas', 'compras_recibidas', 'balance_operativo', 'movimientos']);

        $this->withHeader('Authorization', 'Bearer '.$tokenAdm)
            ->getJson('/api/auditoria')
            ->assertStatus(200);

        $csvVentas = $this->withHeader('Authorization', 'Bearer '.$tokenAdm)->get('/api/ventas/exportar/excel');
        $csvVentas->assertStatus(200);
        $csvText = $csvVentas->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csvText);
        $this->assertStringContainsString("'=MALICIOSO", $csvText);

        // Alertas: resumen, sincronización y atender todas
        $this->withHeader('Authorization', 'Bearer '.$tokenAdm)
            ->getJson('/api/alertas/resumen')
            ->assertStatus(200)
            ->assertJsonPath('productos_proximos_a_vencer', 1);

        $this->withHeader('Authorization', 'Bearer '.$tokenAdm)
            ->postJson('/api/alertas/sincronizar')
            ->assertStatus(200);

        $this->withHeader('Authorization', 'Bearer '.$tokenAdm)
            ->patchJson('/api/alertas/atender-todas')
            ->assertStatus(200);
    }
}
