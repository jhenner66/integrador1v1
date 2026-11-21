<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class NuevasFuncionalidadesTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $admin;
    private Usuario $vendedor;
    private Usuario $almacen;
    private Usuario $cliente1;
    private Usuario $cliente2;
    private Categoria $categoria;
    private Proveedor $proveedor;
    private Producto $producto;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Usuario::create([
            'nombre' => 'Admin General',
            'email' => 'admin.pdf@dtodo.com',
            'password' => Hash::make('Admin1234'),
            'rol' => 'administrador',
            'activo' => true,
        ]);

        $this->vendedor = Usuario::create([
            'nombre' => 'Vendedor Caja',
            'email' => 'vendedor.pdf@dtodo.com',
            'password' => Hash::make('Vend1234'),
            'rol' => 'vendedor',
            'activo' => true,
        ]);

        $this->almacen = Usuario::create([
            'nombre' => 'Almacen Central',
            'email' => 'almacen.pdf@dtodo.com',
            'password' => Hash::make('Alm12345'),
            'rol' => 'almacen',
            'activo' => true,
        ]);

        $this->cliente1 = Usuario::create([
            'nombre' => 'María Quispe',
            'email' => '70000001@cliente.dtodo.com',
            'password' => Hash::make('Cli12345'),
            'rol' => 'cliente',
            'dni' => '70000001',
            'activo' => true,
        ]);

        $this->cliente2 = Usuario::create([
            'nombre' => 'Carlos Ramos',
            'email' => '70000002@cliente.dtodo.com',
            'password' => Hash::make('Cli12345'),
            'rol' => 'cliente',
            'dni' => '70000002',
            'activo' => true,
        ]);

        $this->categoria = Categoria::create(['nombre' => 'Abarrotes']);
        $this->proveedor = Proveedor::create([
            'nombre' => 'Distribuidora Pacífico SAC',
            'direccion' => 'Av. Argentina 1200, Lima',
        ]);
        $this->producto = Producto::create([
            'id_categoria' => $this->categoria->id_categoria,
            'codigo' => 'AB-201',
            'codigo_barras' => '7750001234567',
            'nombre' => 'Arroz Extra 5Kg',
            'precio' => 22.50,
            'stock' => 20,
            'stock_minimo' => 5,
            'activo' => true,
        ]);
    }

    public function test_consulta_documento_dni_resuelve_local_y_respaldo_deterministico_y_valida_formato(): void
    {
        $resLocal = $this->getJson('/api/consultas/documento/70000001');
        $resLocal->assertStatus(200)
            ->assertJson([
                'tipo' => 'DNI',
                'numero' => '70000001',
                'nombre_completo' => 'María Quispe',
                'fuente' => 'local',
            ]);

        $resFallback1 = $this->getJson('/api/consultas/documento/12345678');
        $resFallback1->assertStatus(200)
            ->assertJsonStructure(['tipo', 'numero', 'nombre_completo', 'nombres', 'apellidos', 'fuente'])
            ->assertJsonFragment(['tipo' => 'DNI', 'numero' => '12345678']);

        $nombre = (string) $resFallback1->json('nombre_completo');
        $this->assertNotSame('', trim($nombre));

        // La generación de respaldo debe ser determinística para el mismo número
        $resFallback2 = $this->getJson('/api/consultas/documento/12345678');
        $resFallback2->assertStatus(200)
            ->assertJsonPath('nombre_completo', $nombre);

        $this->getJson('/api/consultas/documento/abc12')->assertStatus(422);
        $this->getJson('/api/consultas/documento/1234567')->assertStatus(422);
    }

    public function test_consulta_documento_ruc_valida_digito_verificador_sunat(): void
    {
        // RUC jurídico válido (20131312955 -> dígito verificador 5)
        $resSunat = $this->getJson('/api/consultas/documento/20131312955');
        $resSunat->assertStatus(200)
            ->assertJsonStructure(['tipo', 'numero', 'razon_social', 'estado', 'condicion', 'direccion', 'fuente'])
            ->assertJsonFragment([
                'tipo' => 'RUC',
                'numero' => '20131312955',
                'estado' => 'ACTIVO',
                'condicion' => 'HABIDO',
            ]);
        $razon = (string) $resSunat->json('razon_social');
        $this->assertNotSame('', trim($razon));

        // La resolución debe ser determinística ante el mismo RUC
        $this->getJson('/api/consultas/documento/20131312955')
            ->assertStatus(200)
            ->assertJsonPath('razon_social', $razon);

        // Otro RUC válido (20600000005 -> dígito verificador 5)
        $resValido = $this->getJson('/api/consultas/documento/20600000005');
        $resValido->assertStatus(200)
            ->assertJsonFragment([
                'tipo' => 'RUC',
                'numero' => '20600000005',
                'estado' => 'ACTIVO',
                'condicion' => 'HABIDO',
            ]);
        $this->assertNotSame('', trim((string) $resValido->json('razon_social')));

        // Dígito verificador incorrecto (20600000005 es el válido)
        $this->getJson('/api/consultas/documento/20600000009')->assertStatus(422);
        $this->getJson('/api/consultas/documento/20600000001')->assertStatus(422);
    }

    public function test_comprobante_venta_pdf_respeta_propiedad_y_genera_pdf_valido(): void
    {
        $tokenCli1 = $this->cliente1->createToken('c1')->plainTextToken;
        $tokenCli2 = $this->cliente2->createToken('c2')->plainTextToken;
        $tokenVend = $this->vendedor->createToken('vend')->plainTextToken;

        $resVenta = $this->withHeader('Authorization', 'Bearer '.$tokenCli1)
            ->postJson('/api/ventas', [
                'tipo_comprobante' => 'boleta',
                'metodo_pago' => 'yape',
                'detalles' => [
                    ['id_producto' => $this->producto->id_producto, 'cantidad' => 2],
                ],
            ]);
        $resVenta->assertStatus(201);
        $ventaId = $resVenta->json('id_venta');

        // Dueño de la venta obtiene PDF real
        $pdfOwner = $this->withHeader('Authorization', 'Bearer '.$tokenCli1)
            ->get("/api/ventas/{$ventaId}/pdf");
        $pdfOwner->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfOwner->headers->get('content-type'));
        $contenido = $pdfOwner->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $contenido);
        $this->assertStringContainsString('%%EOF', $contenido);

        // Personal autorizado (vendedor) también puede descargar el comprobante
        $this->app['auth']->forgetGuards();
        $pdfVendedor = $this->withHeader('Authorization', 'Bearer '.$tokenVend)
            ->get("/api/ventas/{$ventaId}/pdf");
        $pdfVendedor->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfVendedor->headers->get('content-type'));

        // Otro cliente no puede ver ni descargar comprobante ajeno
        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$tokenCli2)
            ->get("/api/ventas/{$ventaId}/pdf")
            ->assertStatus(403);
    }

    public function test_reportes_y_orden_compra_pdf_generan_archivos_validos_con_rbac(): void
    {
        $tokenAdm = $this->admin->createToken('adm')->plainTextToken;
        $tokenVend = $this->vendedor->createToken('vend')->plainTextToken;
        $tokenAlm = $this->almacen->createToken('alm')->plainTextToken;
        $tokenCli = $this->cliente1->createToken('cli')->plainTextToken;

        // Registrar una venta y una orden de compra de prueba
        $this->withHeader('Authorization', 'Bearer '.$tokenVend)
            ->postJson('/api/ventas', [
                'tipo_comprobante' => 'factura',
                'metodo_pago' => 'tarjeta',
                'detalles' => [
                    ['id_producto' => $this->producto->id_producto, 'cantidad' => 1],
                ],
            ])->assertStatus(201);

        $this->app['auth']->forgetGuards();
        $resPedido = $this->withHeader('Authorization', 'Bearer '.$tokenAdm)
            ->postJson('/api/pedidos', [
                'id_proveedor' => $this->proveedor->id_proveedor,
                'fecha' => now()->toDateString(),
                'fecha_estimada_entrega' => now()->addDays(3)->toDateString(),
                'detalles' => [
                    ['id_producto' => $this->producto->id_producto, 'cantidad' => 5, 'precio_unitario' => 18.00],
                ],
            ]);
        $resPedido->assertStatus(201);
        $pedidoId = $resPedido->json('id_pedido');

        // 1. Reporte de ventas PDF (administrador y vendedor)
        $pdfVentas = $this->withHeader('Authorization', 'Bearer '.$tokenAdm)->get('/api/ventas/exportar/pdf');
        $pdfVentas->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfVentas->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-1.4', $pdfVentas->getContent());

        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$tokenVend)->get('/api/ventas/exportar/pdf')->assertStatus(200);

        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$tokenAlm)->get('/api/ventas/exportar/pdf')->assertStatus(403);

        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$tokenCli)->get('/api/ventas/exportar/pdf')->assertStatus(403);

        // 2. Inventario valorizado PDF (administrador y almacen)
        $this->app['auth']->forgetGuards();
        $pdfInv = $this->withHeader('Authorization', 'Bearer '.$tokenAlm)->get('/api/reportes/inventario/exportar/pdf');
        $pdfInv->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfInv->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-1.4', $pdfInv->getContent());

        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$tokenAdm)->get('/api/reportes/inventario/exportar/pdf')->assertStatus(200);

        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$tokenCli)->get('/api/reportes/inventario/exportar/pdf')->assertStatus(403);

        // 3. Orden de compra PDF (administrador y almacen)
        $this->app['auth']->forgetGuards();
        $pdfOrden = $this->withHeader('Authorization', 'Bearer '.$tokenAdm)->get("/api/pedidos/{$pedidoId}/pdf");
        $pdfOrden->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfOrden->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-1.4', $pdfOrden->getContent());

        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$tokenAlm)->get("/api/pedidos/{$pedidoId}/pdf")->assertStatus(200);

        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$tokenVend)->get("/api/pedidos/{$pedidoId}/pdf")->assertStatus(403);

        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$tokenCli)->get("/api/pedidos/{$pedidoId}/pdf")->assertStatus(403);
    }
}
