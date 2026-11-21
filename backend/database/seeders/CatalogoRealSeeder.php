<?php

namespace Database\Seeders;

use App\Services\AlertaStockService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CatalogoRealSeeder extends Seeder
{
    public function run(): void
    {
        $ahora = now();

        // 1. Asegurar categorías reales sin duplicar las existentes
        $categoriasBase = [
            'Abarrotes' => 'Arroz, aceites, menestras, fideos y conservas',
            'Bebidas' => 'Gaseosas, aguas minerales, jugos y néctares',
            'Lácteos' => 'Leches, yogures, quesos, mantequilla y huevos',
            'Limpieza' => 'Lejías, detergentes, lavavajillas y papel hogar',
            'Snacks' => 'Papas, galletas, chocolates y piqueos',
            'Cuidado Personal' => 'Higiene diaria, jabones, shampoo y cuidado bucal',
            'Panadería y Desayuno' => 'Panes de molde, avena, café y mermeladas',
        ];

        $catIds = [];
        foreach ($categoriasBase as $nombre => $descripcion) {
            $existente = DB::table('categorias')->where('nombre', $nombre)->first();
            if ($existente) {
                $catIds[$nombre] = $existente->id_categoria;
            } else {
                $catIds[$nombre] = DB::table('categorias')->insertGetId([
                    'nombre' => $nombre,
                    'descripcion' => $descripcion,
                    'created_at' => $ahora,
                    'updated_at' => $ahora,
                ]);
            }
        }

        // 2. Desactivar registros de prueba inválidos si existen (preserva integridad referencial)
        DB::table('productos')
            ->whereIn('codigo', ['a4484', '2', '443', 'A002', 'a0035'])
            ->update(['activo' => false, 'updated_at' => $ahora]);

        // Mejorar el producto LI0001 existente si estaba como 'clorox'
        DB::table('productos')
            ->where('codigo', 'LI0001')
            ->update([
                'nombre' => 'Lejía Clorox Tradicional 1 L',
                'descripcion' => 'Desinfectante líquido multiusos',
                'codigo_barras' => '7750885012341',
                'precio' => 4.50,
                'activo' => true,
                'updated_at' => $ahora,
            ]);

        // 3. Catálogo real de minimarket peruano
        $productos = [
            // Abarrotes
            ['cat' => 'Abarrotes', 'codigo' => 'ABR001', 'cb' => '7750243001014', 'nombre' => 'Arroz Costeño Extra 5 kg', 'desc' => 'Arroz superior graneado en bolsa familiar', 'precio' => 21.50, 'stock' => 28, 'min' => 8, 'dias' => 240],
            ['cat' => 'Abarrotes', 'codigo' => 'ABR002', 'cb' => '7750243001021', 'nombre' => 'Aceite Primor Clásico 1 L', 'desc' => 'Aceite vegetal refinado 100% puro', 'precio' => 11.90, 'stock' => 24, 'min' => 8, 'dias' => 270],
            ['cat' => 'Abarrotes', 'codigo' => 'ABR003', 'cb' => '7750243001038', 'nombre' => 'Azúcar Rubia Cartavio 1 kg', 'desc' => 'Azúcar rubia doméstica bolsa sellada', 'precio' => 4.60, 'stock' => 42, 'min' => 12, 'dias' => 300],
            ['cat' => 'Abarrotes', 'codigo' => 'ABR004', 'cb' => '7750243001045', 'nombre' => 'Fideos Don Vittorio Tallarín 500 g', 'desc' => 'Pasta larga de sémola de trigo', 'precio' => 3.40, 'stock' => 36, 'min' => 10, 'dias' => 210],
            ['cat' => 'Abarrotes', 'codigo' => 'ABR005', 'cb' => '7750243001052', 'nombre' => 'Filete de Atún Florida 170 g', 'desc' => 'Atún en aceite vegetal abre fácil', 'precio' => 6.20, 'stock' => 30, 'min' => 10, 'dias' => 360],
            ['cat' => 'Abarrotes', 'codigo' => 'ABR006', 'cb' => '7750243001069', 'nombre' => 'Lenteja Costeño 500 g', 'desc' => 'Menestra seleccionada de primera', 'precio' => 5.40, 'stock' => 22, 'min' => 8, 'dias' => 200],
            ['cat' => 'Abarrotes', 'codigo' => 'ABR007', 'cb' => '7750243001076', 'nombre' => 'Sal de Mesa Emsal 1 kg', 'desc' => 'Sal yodada fina para cocina', 'precio' => 2.20, 'stock' => 45, 'min' => 12, 'dias' => 500],

            // Bebidas
            ['cat' => 'Bebidas', 'codigo' => 'BEB001', 'cb' => '7750182001012', 'nombre' => 'Inca Kola 1.5 L', 'desc' => 'Bebida gaseosa sabor nacional botella PET', 'precio' => 6.50, 'stock' => 24, 'min' => 8, 'dias' => 150],
            ['cat' => 'Bebidas', 'codigo' => 'BEB002', 'cb' => '7750182001029', 'nombre' => 'Coca-Cola Original 1.5 L', 'desc' => 'Gaseosa clásica familiar sin retorno', 'precio' => 6.80, 'stock' => 22, 'min' => 8, 'dias' => 150],
            ['cat' => 'Bebidas', 'codigo' => 'BEB003', 'cb' => '7750182001036', 'nombre' => 'Pepsi Personal 500 ml', 'desc' => 'Bebida gasificada sabor cola', 'precio' => 2.50, 'stock' => 36, 'min' => 12, 'dias' => 140],
            ['cat' => 'Bebidas', 'codigo' => 'BEB004', 'cb' => '7750182001043', 'nombre' => 'Agua San Mateo Sin Gas 625 ml', 'desc' => 'Agua mineral de manantial con tapa rosca', 'precio' => 2.00, 'stock' => 54, 'min' => 15, 'dias' => 320],
            ['cat' => 'Bebidas', 'codigo' => 'BEB005', 'cb' => '7750182001050', 'nombre' => 'Frugos del Valle Durazno 1 L', 'desc' => 'Néctar de durazno en caja Tetra Pak', 'precio' => 5.20, 'stock' => 20, 'min' => 8, 'dias' => 120],
            ['cat' => 'Bebidas', 'codigo' => 'BEB006', 'cb' => '7750182001067', 'nombre' => 'Cifrut Citrus Punch 500 ml', 'desc' => 'Bebida refrescante sabor cítrico', 'precio' => 1.80, 'stock' => 40, 'min' => 12, 'dias' => 110],

            // Lácteos
            ['cat' => 'Lácteos', 'codigo' => 'LAC001', 'cb' => '7750885002014', 'nombre' => 'Leche Gloria Azul 400 g', 'desc' => 'Leche evaporada entera lata tradicional', 'precio' => 4.20, 'stock' => 60, 'min' => 15, 'dias' => 180],
            ['cat' => 'Lácteos', 'codigo' => 'LAC002', 'cb' => '7750885002021', 'nombre' => 'Yogurt Gloria Fresa 1 L', 'desc' => 'Yogurt bebible con probióticos', 'precio' => 7.80, 'stock' => 18, 'min' => 6, 'dias' => 24],
            ['cat' => 'Lácteos', 'codigo' => 'LAC003', 'cb' => '7750885002038', 'nombre' => 'Queso Edam Laive 200 g', 'desc' => 'Queso semiduro laminado en empaque sellado', 'precio' => 12.50, 'stock' => 14, 'min' => 5, 'dias' => 35],
            ['cat' => 'Lácteos', 'codigo' => 'LAC004', 'cb' => '7750885002045', 'nombre' => 'Mantequilla Gloria con Sal 200 g', 'desc' => 'Mantequilla de pura leche en barra', 'precio' => 9.90, 'stock' => 16, 'min' => 5, 'dias' => 60],
            ['cat' => 'Lácteos', 'codigo' => 'LAC005', 'cb' => '7750885002052', 'nombre' => 'Huevos Pardos La Calera x15 un.', 'desc' => 'Bandeja de huevos frescos seleccionados', 'precio' => 10.80, 'stock' => 20, 'min' => 6, 'dias' => 18],

            // Snacks
            ['cat' => 'Snacks', 'codigo' => 'SNK001', 'cb' => '7750321003011', 'nombre' => 'Papas Lays Clásicas 45 g', 'desc' => 'Hojuelas de papa crujientes con sal', 'precio' => 2.50, 'stock' => 32, 'min' => 10, 'dias' => 90],
            ['cat' => 'Snacks', 'codigo' => 'SNK002', 'cb' => '7750321003028', 'nombre' => 'Galletas Oreo Pack x6 un.', 'desc' => 'Galletas de chocolate rellenas de crema', 'precio' => 5.50, 'stock' => 28, 'min' => 8, 'dias' => 150],
            ['cat' => 'Snacks', 'codigo' => 'SNK003', 'cb' => '7750321003035', 'nombre' => 'Chocolate Sublime Clásico 30 g', 'desc' => 'Chocolate con leche y maní', 'precio' => 2.20, 'stock' => 45, 'min' => 12, 'dias' => 160],
            ['cat' => 'Snacks', 'codigo' => 'SNK004', 'cb' => '7750321003042', 'nombre' => 'Chizitos Frito Lay 42 g', 'desc' => 'Snack horneado sabor queso', 'precio' => 2.00, 'stock' => 34, 'min' => 10, 'dias' => 90],

            // Panadería y Desayuno
            ['cat' => 'Panadería y Desayuno', 'codigo' => 'PAN001', 'cb' => '7750456004018', 'nombre' => 'Pan de Molde Bimbo Blanco 500 g', 'desc' => 'Pan de molde suave sin corteza extra tierno', 'precio' => 8.90, 'stock' => 15, 'min' => 5, 'dias' => 10],
            ['cat' => 'Panadería y Desayuno', 'codigo' => 'PAN002', 'cb' => '7750456004025', 'nombre' => 'Café Altomayo Clásico 50 g', 'desc' => 'Café instantáneo liofilizado aroma intenso', 'precio' => 7.50, 'stock' => 24, 'min' => 6, 'dias' => 280],
            ['cat' => 'Panadería y Desayuno', 'codigo' => 'PAN003', 'cb' => '7750456004032', 'nombre' => 'Avena Quaker 3 Ositos 500 g', 'desc' => 'Hojuelas de avena precocida', 'precio' => 5.80, 'stock' => 26, 'min' => 8, 'dias' => 220],
            ['cat' => 'Panadería y Desayuno', 'codigo' => 'PAN004', 'cb' => '7750456004049', 'nombre' => 'Mermelada Gloria Fresa 315 g', 'desc' => 'Mermelada de fresa en frasco doypack', 'precio' => 6.40, 'stock' => 18, 'min' => 6, 'dias' => 190],

            // Limpieza
            ['cat' => 'Limpieza', 'codigo' => 'LIM002', 'cb' => '7750678005015', 'nombre' => 'Detergente Bolívar Floral 750 g', 'desc' => 'Detergente en polvo cuidado total de prendas', 'precio' => 9.80, 'stock' => 22, 'min' => 6, 'dias' => null],
            ['cat' => 'Limpieza', 'codigo' => 'LIM003', 'cb' => '7750678005022', 'nombre' => 'Lavavajillas Ayudín Limón 500 g', 'desc' => 'Pasta lavavajillas desengrasante aroma limón', 'precio' => 6.90, 'stock' => 20, 'min' => 6, 'dias' => null],
            ['cat' => 'Limpieza', 'codigo' => 'LIM004', 'cb' => '7750678005039', 'nombre' => 'Papel Higiénico Suave x4 rollos', 'desc' => 'Doble hoja extra suave rendimiento familiar', 'precio' => 7.20, 'stock' => 30, 'min' => 10, 'dias' => null],

            // Cuidado Personal
            ['cat' => 'Cuidado Personal', 'codigo' => 'CUI001', 'cb' => '7750789006012', 'nombre' => 'Jabón Bolívar Glicerina x3 un.', 'desc' => 'Pack de jabón de tocador hidratante', 'precio' => 8.50, 'stock' => 24, 'min' => 8, 'dias' => null],
            ['cat' => 'Cuidado Personal', 'codigo' => 'CUI002', 'cb' => '7750789006029', 'nombre' => 'Shampoo Head & Shoulders 375 ml', 'desc' => 'Control caspa limpieza renovadora', 'precio' => 18.90, 'stock' => 14, 'min' => 4, 'dias' => null],
            ['cat' => 'Cuidado Personal', 'codigo' => 'CUI003', 'cb' => '7750789006036', 'nombre' => 'Pasta Dental Colgate Triple Acción 75 ml', 'desc' => 'Protección anticaries y frescura menta', 'precio' => 5.90, 'stock' => 32, 'min' => 10, 'dias' => null],
        ];

        foreach ($productos as $p) {
            $existente = DB::table('productos')->where('codigo', $p['codigo'])->first();
            $datos = [
                'id_categoria' => $catIds[$p['cat']],
                'codigo' => $p['codigo'],
                'codigo_barras' => $p['cb'],
                'nombre' => $p['nombre'],
                'descripcion' => $p['desc'],
                'precio' => $p['precio'],
                'stock_minimo' => $p['min'],
                'fecha_vencimiento' => $p['dias'] !== null ? $ahora->copy()->addDays($p['dias'])->toDateString() : null,
                'activo' => true,
                'updated_at' => $ahora,
            ];

            if ($existente) {
                if ((int) $existente->stock <= 0) {
                    $datos['stock'] = $p['stock'];
                }
                DB::table('productos')->where('id_producto', $existente->id_producto)->update($datos);
            } else {
                $datos['stock'] = $p['stock'];
                $datos['created_at'] = $ahora;
                DB::table('productos')->insert($datos);
            }
        }

        app(AlertaStockService::class)->sincronizarTodas();
    }
}
