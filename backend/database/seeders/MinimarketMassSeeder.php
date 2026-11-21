<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class MinimarketMassSeeder extends Seeder
{
    public function run(): void
    {
        $fecha = now();

        // 1. Usuarios base
        $usuarios = [
            [
                'id_usuario' => 1,
                'nombre' => 'Administrador DTodo',
                'email' => 'admin@dtodo.com',
                'password' => Hash::make('Admin1234!'),
                'rol' => 'administrador',
                'activo' => true,
                'dni' => null,
                'created_at' => $fecha,
                'updated_at' => $fecha,
            ],
            [
                'id_usuario' => 2,
                'nombre' => 'Vendedor Caja',
                'email' => 'vendedor@dtodo.com',
                'password' => Hash::make('Vendedor123!'),
                'rol' => 'vendedor',
                'activo' => true,
                'dni' => null,
                'created_at' => $fecha,
                'updated_at' => $fecha,
            ],
            [
                'id_usuario' => 3,
                'nombre' => 'Encargado Almacén',
                'email' => 'almacen@dtodo.com',
                'password' => Hash::make('Almacen123!'),
                'rol' => 'almacen',
                'activo' => true,
                'dni' => null,
                'created_at' => $fecha,
                'updated_at' => $fecha,
            ],
            [
                'id_usuario' => 4,
                'nombre' => 'Cliente Demo',
                'email' => '12345678@cliente.dtodo.com',
                'password' => Hash::make('ClienteDemoRandom!2026'),
                'rol' => 'cliente',
                'activo' => true,
                'dni' => '12345678',
                'created_at' => $fecha,
                'updated_at' => $fecha,
            ],
        ];
        DB::table('usuarios')->insertOrIgnore($usuarios);

        // 2. Categorías
        $categorias = [
            ['id_categoria' => 1, 'nombre' => 'Abarrotes', 'descripcion' => 'Productos de primera necesidad', 'created_at' => $fecha, 'updated_at' => $fecha],
            ['id_categoria' => 2, 'nombre' => 'Bebidas', 'descripcion' => 'Gaseosas, jugos y aguas', 'created_at' => $fecha, 'updated_at' => $fecha],
            ['id_categoria' => 3, 'nombre' => 'Lácteos', 'descripcion' => 'Leche, quesos y yogures', 'created_at' => $fecha, 'updated_at' => $fecha],
            ['id_categoria' => 4, 'nombre' => 'Limpieza', 'descripcion' => 'Detergentes, lejías y cuidado del hogar', 'created_at' => $fecha, 'updated_at' => $fecha],
            ['id_categoria' => 5, 'nombre' => 'Snacks y Panadería', 'descripcion' => 'Galletas, chocolates, panes y snacks', 'created_at' => $fecha, 'updated_at' => $fecha],
        ];
        DB::table('categorias')->insertOrIgnore($categorias);

        // 3. Proveedores
        $proveedores = [
            ['id_proveedor' => 1, 'nombre' => 'Distribuidora Norte S.A.C.', 'contacto' => 'Carlos Mendoza', 'telefono' => '987654321', 'email' => 'ventas@distrinorte.com', 'direccion' => 'Av. Industrial 450, Lima', 'created_at' => $fecha, 'updated_at' => $fecha],
            ['id_proveedor' => 2, 'nombre' => 'Lácteos del Valle S.R.L.', 'contacto' => 'Ana Paredes', 'telefono' => '976543210', 'email' => 'pedidos@lacteosvalle.com', 'direccion' => 'Jr. Los Pinos 210, Lima', 'created_at' => $fecha, 'updated_at' => $fecha],
            ['id_proveedor' => 3, 'nombre' => 'Bebidas y Refrescos Perú', 'contacto' => 'Luis Torres', 'telefono' => '965432109', 'email' => 'contacto@bebidasperu.com', 'direccion' => 'Av. Argentina 1200, Callao', 'created_at' => $fecha, 'updated_at' => $fecha],
        ];
        DB::table('proveedores')->insertOrIgnore($proveedores);

        // 4. Productos
        $productos = [
            ['id_producto' => 1, 'id_categoria' => 1, 'codigo' => 'ABR-001', 'codigo_barras' => '7750001000011', 'nombre' => 'Arroz Extra 1 kg', 'descripcion' => 'Arroz blanco seleccionado', 'precio' => 4.80, 'stock' => 45, 'stock_minimo' => 10, 'fecha_vencimiento' => $fecha->copy()->addMonths(8)->toDateString(), 'activo' => true, 'created_at' => $fecha, 'updated_at' => $fecha],
            ['id_producto' => 2, 'id_categoria' => 1, 'codigo' => 'ABR-002', 'codigo_barras' => '7750001000028', 'nombre' => 'Aceite Vegetal 1 L', 'descripcion' => 'Botella de aceite vegetal', 'precio' => 8.90, 'stock' => 6, 'stock_minimo' => 8, 'fecha_vencimiento' => $fecha->copy()->addMonths(10)->toDateString(), 'activo' => true, 'created_at' => $fecha, 'updated_at' => $fecha],
            ['id_producto' => 3, 'id_categoria' => 3, 'codigo' => 'LAC-001', 'codigo_barras' => '7750002000018', 'nombre' => 'Leche Fresca Entera 1 L', 'descripcion' => 'Caja UHT entera', 'precio' => 5.50, 'stock' => 28, 'stock_minimo' => 10, 'fecha_vencimiento' => $fecha->copy()->addDays(15)->toDateString(), 'activo' => true, 'created_at' => $fecha, 'updated_at' => $fecha],
            ['id_producto' => 4, 'id_categoria' => 3, 'codigo' => 'LAC-002', 'codigo_barras' => '7750002000025', 'nombre' => 'Yogurt Natural 1 L', 'descripcion' => 'Yogurt bebible natural', 'precio' => 7.90, 'stock' => 14, 'stock_minimo' => 6, 'fecha_vencimiento' => $fecha->copy()->addDays(12)->toDateString(), 'activo' => true, 'created_at' => $fecha, 'updated_at' => $fecha],
            ['id_producto' => 5, 'id_categoria' => 2, 'codigo' => 'BEB-001', 'codigo_barras' => '7750003000015', 'nombre' => 'Agua Sin Gas 2.5 L', 'descripcion' => 'Botella familiar', 'precio' => 3.20, 'stock' => 60, 'stock_minimo' => 15, 'fecha_vencimiento' => $fecha->copy()->addMonths(12)->toDateString(), 'activo' => true, 'created_at' => $fecha, 'updated_at' => $fecha],
            ['id_producto' => 6, 'id_categoria' => 4, 'codigo' => 'LIM-001', 'codigo_barras' => '7750004000012', 'nombre' => 'Detergente en Polvo 800 g', 'descripcion' => 'Aroma floral', 'precio' => 10.50, 'stock' => 4, 'stock_minimo' => 6, 'fecha_vencimiento' => null, 'activo' => true, 'created_at' => $fecha, 'updated_at' => $fecha],
            ['id_producto' => 7, 'id_categoria' => 5, 'codigo' => 'SNK-001', 'codigo_barras' => '7750005000019', 'nombre' => 'Pan Integral Artesanal 500 g', 'descripcion' => 'Bolsa sellada', 'precio' => 6.50, 'stock' => 12, 'stock_minimo' => 5, 'fecha_vencimiento' => $fecha->copy()->addDays(5)->toDateString(), 'activo' => true, 'created_at' => $fecha, 'updated_at' => $fecha],
        ];
        DB::table('productos')->insertOrIgnore($productos);

        // 5. Alertas iniciales coherentes
        DB::table('alertas')->insertOrIgnore([
            ['id_alerta' => 1, 'id_producto' => 2, 'tipo' => 'stock_bajo', 'mensaje' => 'Stock bajo: Aceite Vegetal 1 L tiene 6 unidades (mínimo 8).', 'atendida' => false, 'created_at' => $fecha, 'updated_at' => $fecha],
            ['id_alerta' => 2, 'id_producto' => 6, 'tipo' => 'stock_bajo', 'mensaje' => 'Stock bajo: Detergente en Polvo 800 g tiene 4 unidades (mínimo 6).', 'atendida' => false, 'created_at' => $fecha, 'updated_at' => $fecha],
        ]);
    }
}
