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

class ProductoInventarioTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $admin;
    private Categoria $categoria;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Usuario::create([
            'nombre' => 'Admin Inventario',
            'email' => 'admin@dtodo.com',
            'password' => Hash::make('Admin1234'),
            'rol' => 'administrador',
            'activo' => true,
        ]);

        $this->categoria = Categoria::create([
            'nombre' => 'Lácteos',
            'descripcion' => 'Leche y derivados',
        ]);
    }

    public function test_product_crud_movements_alerts_and_reactivation(): void
    {
        $token = $this->admin->createToken('adm')->plainTextToken;
        $headers = ['Authorization' => 'Bearer '.$token];

        // 1. Crear producto con stock bajo para disparar alerta e ingreso inicial
        $resCreate = $this->withHeaders($headers)->postJson('/api/productos', [
            'id_categoria' => $this->categoria->id_categoria,
            'codigo' => 'LAC-001',
            'codigo_barras' => '7750001112223',
            'nombre' => 'Leche Fresca 1L',
            'descripcion' => 'Botella UHT',
            'precio' => 5.50,
            'stock' => 4,
            'stock_minimo' => 5,
            'fecha_vencimiento' => now()->addDays(10)->toDateString(),
        ]);

        $resCreate->assertStatus(201)->assertJsonPath('codigo', 'LAC-001');
        $prodId = $resCreate->json('id_producto');

        $this->assertDatabaseHas('movimiento_inventario', [
            'id_producto' => $prodId,
            'tipo_movimiento' => 'entrada',
            'cantidad' => 4,
            'referencia_tipo' => 'creacion',
        ]);

        $this->assertDatabaseHas('alertas', [
            'id_producto' => $prodId,
            'tipo' => 'stock_bajo',
            'atendida' => false,
        ]);

        // 2. Show y búsqueda por código de barras
        $this->withHeaders($headers)->getJson("/api/productos/{$prodId}")
            ->assertStatus(200)
            ->assertJsonPath('nombre', 'Leche Fresca 1L');

        $this->withHeaders($headers)->getJson('/api/productos/codigo-barras/7750001112223')
            ->assertStatus(200)
            ->assertJsonPath('id_producto', $prodId);

        // 3. Update modificando stock directamente registra ajuste y resuelve alerta
        $this->withHeaders($headers)->putJson("/api/productos/{$prodId}", [
            'stock' => 12,
            'precio' => 5.80,
        ])->assertStatus(200)->assertJsonPath('stock', 12);

        $this->assertDatabaseHas('movimiento_inventario', [
            'id_producto' => $prodId,
            'tipo_movimiento' => 'entrada',
            'cantidad' => 8,
            'referencia_tipo' => 'ajuste',
        ]);

        $this->assertTrue((bool) Alerta::where('id_producto', $prodId)->first()->atendida);

        // 4. Movimiento manual: bloquea salida mayor al stock, permite salida válida
        $this->withHeaders($headers)->postJson("/api/productos/{$prodId}/movimiento", [
            'tipo_movimiento' => 'salida',
            'cantidad' => 50,
            'motivo' => 'Exceso',
        ])->assertStatus(422);

        $this->withHeaders($headers)->postJson("/api/productos/{$prodId}/movimiento", [
            'tipo_movimiento' => 'salida',
            'cantidad' => 2,
            'motivo' => '=MermaPrueba',
        ])->assertStatus(201);

        // 5. Exportación de Kardex con BOM y neutralización de fórmulas CSV
        $csvRes = $this->withHeaders($headers)->get('/api/movimientos/exportar');
        $csvRes->assertStatus(200);
        $contenido = $csvRes->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $contenido);
        $this->assertStringContainsString("'=MermaPrueba", $contenido);

        // 6. Baja lógica y reactivación
        $this->withHeaders($headers)->deleteJson("/api/productos/{$prodId}")
            ->assertStatus(200);
        $this->assertFalse((bool) Producto::find($prodId)->activo);

        $this->withHeaders($headers)->patchJson("/api/productos/{$prodId}/reactivar")
            ->assertStatus(200)
            ->assertJsonPath('activo', true);
    }

    public function test_category_and_provider_cannot_be_deleted_when_referenced(): void
    {
        $token = $this->admin->createToken('adm')->plainTextToken;
        $headers = ['Authorization' => 'Bearer '.$token];

        Producto::create([
            'id_categoria' => $this->categoria->id_categoria,
            'codigo' => 'REF-01',
            'nombre' => 'Producto Enlazado',
            'precio' => 10,
            'stock' => 5,
            'stock_minimo' => 2,
            'activo' => true,
        ]);

        $this->withHeaders($headers)
            ->deleteJson('/api/categorias/'.$this->categoria->id_categoria)
            ->assertStatus(422);

        $catVacia = Categoria::create(['nombre' => 'Sin Productos']);
        $this->withHeaders($headers)
            ->deleteJson('/api/categorias/'.$catVacia->id_categoria)
            ->assertStatus(200);

        $prov = Proveedor::create(['nombre' => 'Proveedor Libre']);
        $this->withHeaders($headers)
            ->deleteJson('/api/proveedores/'.$prov->id_proveedor)
            ->assertStatus(200);
    }
}
