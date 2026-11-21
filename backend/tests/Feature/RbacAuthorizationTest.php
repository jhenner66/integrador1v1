<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RbacAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $admin;
    private Usuario $almacen;
    private Usuario $vendedor;
    private Usuario $cliente;
    private Categoria $categoria;
    private Proveedor $proveedor;
    private Producto $producto;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Usuario::create([
            'nombre' => 'Admin',
            'email' => 'admin@dtodo.com',
            'password' => Hash::make('Admin1234'),
            'rol' => 'administrador',
            'activo' => true,
        ]);
        $this->almacen = Usuario::create([
            'nombre' => 'Almacén',
            'email' => 'almacen@dtodo.com',
            'password' => Hash::make('Almacen123'),
            'rol' => 'almacen',
            'activo' => true,
        ]);
        $this->vendedor = Usuario::create([
            'nombre' => 'Vendedor',
            'email' => 'vendedor@dtodo.com',
            'password' => Hash::make('Vendedor123'),
            'rol' => 'vendedor',
            'activo' => true,
        ]);
        $this->cliente = Usuario::create([
            'nombre' => 'Cliente',
            'email' => '11223344@cliente.dtodo.com',
            'password' => Hash::make('RandomCliente123'),
            'rol' => 'cliente',
            'dni' => '11223344',
            'activo' => true,
        ]);

        $this->categoria = Categoria::create(['nombre' => 'Abarrotes', 'descripcion' => 'Básicos']);
        $this->proveedor = Proveedor::create(['nombre' => 'Proveedor Uno']);
        $this->producto = Producto::create([
            'id_categoria' => $this->categoria->id_categoria,
            'codigo' => 'P-001',
            'nombre' => 'Arroz 1kg',
            'precio' => 5.00,
            'stock' => 20,
            'stock_minimo' => 5,
            'activo' => true,
        ]);
    }

    public function test_cliente_only_accesses_catalog_and_own_purchases(): void
    {
        $token = $this->cliente->createToken('cli')->plainTextToken;
        $headers = ['Authorization' => 'Bearer '.$token];

        $this->withHeaders($headers)->getJson('/api/productos')->assertStatus(200);
        $this->withHeaders($headers)->getJson('/api/categorias')->assertStatus(200);
        $this->withHeaders($headers)->getJson('/api/mis-compras')->assertStatus(200);

        $this->withHeaders($headers)->getJson('/api/dashboard')->assertStatus(403);
        $this->withHeaders($headers)->getJson('/api/usuarios')->assertStatus(403);
        $this->withHeaders($headers)->getJson('/api/auditoria')->assertStatus(403);
        $this->withHeaders($headers)->getJson('/api/proveedores')->assertStatus(403);
        $this->withHeaders($headers)->getJson('/api/pedidos')->assertStatus(403);
        $this->withHeaders($headers)->getJson('/api/ventas')->assertStatus(403);
        $this->withHeaders($headers)->getJson('/api/ventas/reporte')->assertStatus(403);
        $this->withHeaders($headers)->getJson('/api/alertas')->assertStatus(403);
        $this->withHeaders($headers)->getJson('/api/reportes/inventario')->assertStatus(403);

        $this->withHeaders($headers)->postJson('/api/productos', [
            'id_categoria' => $this->categoria->id_categoria,
            'codigo' => 'HACK-1',
            'nombre' => 'Hack',
            'precio' => 1,
            'stock' => 10,
            'stock_minimo' => 1,
        ])->assertStatus(403);

        $this->withHeaders($headers)->putJson('/api/productos/'.$this->producto->id_producto, [
            'precio' => 0.01,
        ])->assertStatus(403);
    }

    public function test_vendedor_permissions_are_scoped_to_pos_and_sales_reports(): void
    {
        $token = $this->vendedor->createToken('ven')->plainTextToken;
        $headers = ['Authorization' => 'Bearer '.$token];

        $this->withHeaders($headers)->getJson('/api/productos')->assertStatus(200);
        $this->withHeaders($headers)->getJson('/api/ventas')->assertStatus(200);
        $this->withHeaders($headers)->getJson('/api/ventas/reporte')->assertStatus(200);

        $this->withHeaders($headers)->getJson('/api/dashboard')->assertStatus(403);
        $this->withHeaders($headers)->getJson('/api/usuarios')->assertStatus(403);
        $this->withHeaders($headers)->getJson('/api/auditoria')->assertStatus(403);
        $this->withHeaders($headers)->getJson('/api/pedidos')->assertStatus(403);
        $this->withHeaders($headers)->getJson('/api/reportes/inventario')->assertStatus(403);
        $this->withHeaders($headers)->postJson('/api/productos', [])->assertStatus(403);
    }

    public function test_almacen_permissions_are_scoped_to_inventory_orders_and_alerts(): void
    {
        $token = $this->almacen->createToken('alm')->plainTextToken;
        $headers = ['Authorization' => 'Bearer '.$token];

        $this->withHeaders($headers)->getJson('/api/productos')->assertStatus(200);
        $this->withHeaders($headers)->getJson('/api/proveedores')->assertStatus(200);
        $this->withHeaders($headers)->getJson('/api/pedidos')->assertStatus(200);
        $this->withHeaders($headers)->getJson('/api/alertas')->assertStatus(200);
        $this->withHeaders($headers)->getJson('/api/reportes/inventario')->assertStatus(200);

        $this->withHeaders($headers)->getJson('/api/dashboard')->assertStatus(403);
        $this->withHeaders($headers)->getJson('/api/usuarios')->assertStatus(403);
        $this->withHeaders($headers)->getJson('/api/auditoria')->assertStatus(403);
        $this->withHeaders($headers)->getJson('/api/ventas')->assertStatus(403);
        $this->withHeaders($headers)->getJson('/api/reportes/resumen')->assertStatus(403);
        $this->withHeaders($headers)->deleteJson('/api/productos/'.$this->producto->id_producto)->assertStatus(403);
        $this->withHeaders($headers)->deleteJson('/api/categorias/'.$this->categoria->id_categoria)->assertStatus(403);
        $this->withHeaders($headers)->deleteJson('/api/proveedores/'.$this->proveedor->id_proveedor)->assertStatus(403);
    }

    public function test_admin_cannot_deactivate_self_or_last_active_admin(): void
    {
        $token = $this->admin->createToken('adm')->plainTextToken;
        $headers = ['Authorization' => 'Bearer '.$token];

        $this->withHeaders($headers)->deleteJson('/api/usuarios/'.$this->admin->id_usuario)
            ->assertStatus(422);

        $this->withHeaders($headers)->putJson('/api/usuarios/'.$this->admin->id_usuario, [
            'rol' => 'vendedor',
        ])->assertStatus(422);

        $otroAdmin = Usuario::create([
            'nombre' => 'Segundo Admin',
            'email' => 'admin2@dtodo.com',
            'password' => Hash::make('Admin1234'),
            'rol' => 'administrador',
            'activo' => true,
        ]);

        $this->withHeaders($headers)->deleteJson('/api/usuarios/'.$otroAdmin->id_usuario)
            ->assertStatus(200);
    }
}
