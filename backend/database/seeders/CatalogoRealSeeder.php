<?php

namespace Database\Seeders;

use App\Services\AlertaStockService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CatalogoRealSeeder extends Seeder
{
    public function run(): void
    {
        $ahora = now();
        $tieneImagenUrl = Schema::hasColumn('productos', 'imagen_url');

        // 1. Categorías reales de supermercado alineadas con Plaza Vea
        $categoriasBase = [
            'Abarrotes' => 'Arroz, aceites, fideos, azúcares y endulzantes de despensa',
            'Conservas' => 'Atunes, duraznos en almíbar y aceitunas seleccionadas',
            'Lácteos y Huevos' => 'Leches, mezclas lácteas, yogures, mantequillas y huevos frescos',
            'Bebidas' => 'Aguas minerales, gaseosas y bebidas rehidratantes',
            'Snacks y Galletas' => 'Galletas dulces, pastelitos, frutos secos y piqueos',
            'Desayunos y Panadería' => 'Avenas, cafés instantáneos, cereales y panetones',
            'Limpieza' => 'Detergentes, suavizantes, lejías, papel higiénico y ambientadores',
            'Cuidado Personal' => 'Shampoos, acondicionadores, higiene bucal y protección diaria',
        ];

        $catIds = [];
        foreach ($categoriasBase as $nombre => $descripcion) {
            $existente = DB::table('categorias')->where('nombre', $nombre)->first();
            if ($existente) {
                DB::table('categorias')
                    ->where('id_categoria', $existente->id_categoria)
                    ->update(['descripcion' => $descripcion, 'updated_at' => $ahora]);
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

        // 2. Catálogo real extraído de Plaza Vea Supermercado (precios en S/ e imágenes oficiales)
        $productos = [
            // --- ABARROTES (10) ---
            [
                'cat' => 'Abarrotes', 'codigo' => 'PV001', 'cb' => '7751001201475',
                'nombre' => 'Arroz Extra Añejo Premium FARAÓN Bolsa 10Kg',
                'desc' => 'FARAÓN · Bolsa 10 Kg', 'precio' => 44.90, 'stock' => 24, 'min' => 6, 'dias' => 270,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/34333994-184-184/20147595.jpg?v=639195504398970000',
            ],
            [
                'cat' => 'Abarrotes', 'codigo' => 'PV002', 'cb' => '7751001204666',
                'nombre' => 'Arroz Añejo Extra COSTEÑO Saco 10Kg',
                'desc' => 'COSTEÑO · Saco 10 Kg', 'precio' => 41.90, 'stock' => 28, 'min' => 8, 'dias' => 270,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/34976130-184-184/20466651.jpg?v=639234384120530000',
            ],
            [
                'cat' => 'Abarrotes', 'codigo' => 'PV003', 'cb' => '7751001205652',
                'nombre' => "Arroz Extra Añejo BELL'S Saco 10Kg",
                'desc' => "BELL'S · Saco 10 Kg", 'precio' => 39.90, 'stock' => 26, 'min' => 6, 'dias' => 260,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/36027398-184-184/20565232.jpg?v=639239611988100000',
            ],
            [
                'cat' => 'Abarrotes', 'codigo' => 'PV004', 'cb' => '7751001201937',
                'nombre' => "Aceite Vegetal BELL'S Galonera 5L",
                'desc' => "BELL'S · Galonera 5 L", 'precio' => 31.50, 'stock' => 20, 'min' => 5, 'dias' => 300,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/36302918-184-184/20193771.jpg?v=639300038658530000',
            ],
            [
                'cat' => 'Abarrotes', 'codigo' => 'PV005', 'cb' => '7751001202815',
                'nombre' => 'Aceite Vegetal PRIMOR Premium Botella 900ml',
                'desc' => 'PRIMOR · Botella 900 ml', 'precio' => 9.20, 'stock' => 42, 'min' => 10, 'dias' => 280,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/36303076-184-184/20281564.jpg?v=639289678681630000',
            ],
            [
                'cat' => 'Abarrotes', 'codigo' => 'PV006', 'cb' => '7751001202816',
                'nombre' => 'Aceite Vegetal PRIMOR Clásico Botella 900ml',
                'desc' => 'PRIMOR · Botella 900 ml', 'precio' => 8.90, 'stock' => 48, 'min' => 12, 'dias' => 280,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/36303074-184-184/20281566.jpg?v=639264188955000000',
            ],
            [
                'cat' => 'Abarrotes', 'codigo' => 'PV007', 'cb' => '7751001202777',
                'nombre' => 'Fideos DON VITTORIO Spaghetti Bolsa 950g',
                'desc' => 'DON VITTORIO · Bolsa 950 g', 'precio' => 4.70, 'stock' => 50, 'min' => 12, 'dias' => 240,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/35462680-184-184/20277768.jpg?v=639207697520670000',
            ],
            [
                'cat' => 'Abarrotes', 'codigo' => 'PV008', 'cb' => '7751001202811',
                'nombre' => 'Fideos DON VITTORIO Linguini Grosso Bolsa 950g',
                'desc' => 'DON VITTORIO · Bolsa 950 g', 'precio' => 4.70, 'stock' => 36, 'min' => 10, 'dias' => 240,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/35462694-184-184/20281165.jpg?v=639207697567170000',
            ],
            [
                'cat' => 'Abarrotes', 'codigo' => 'PV009', 'cb' => '7751001202375',
                'nombre' => 'Endulzante Natural LAKANTO Sweetener Golden Doypack 800g',
                'desc' => 'LAKANTO · Doypack 800 g', 'precio' => 84.00, 'stock' => 12, 'min' => 4, 'dias' => 365,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/2273544-184-184/20237522.jpg?v=637651063240330000',
            ],
            [
                'cat' => 'Abarrotes', 'codigo' => 'PV010', 'cb' => '7751001200852',
                'nombre' => 'Azúcar Rubia DULFINA Bolsa 1Kg',
                'desc' => 'DULFINA · Bolsa 1 Kg', 'precio' => 4.80, 'stock' => 55, 'min' => 14, 'dias' => 330,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/26947514-184-184/20085254.jpg?v=638236224405030000',
            ],

            // --- CONSERVAS (6) ---
            [
                'cat' => 'Conservas', 'codigo' => 'PV011', 'cb' => '7751002207164',
                'nombre' => 'Durazno en Mitades con Sucralosa COMPASS Lata 410g',
                'desc' => 'COMPASS · Lata 410 g', 'precio' => 5.90, 'stock' => 28, 'min' => 8, 'dias' => 360,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/36513995-184-184/20716492.jpg?v=639318242103430000',
            ],
            [
                'cat' => 'Conservas', 'codigo' => 'PV012', 'cb' => '7751002207113',
                'nombre' => 'Sólido de Atún en Aceite de Girasol FLORIDA Caja 170g',
                'desc' => 'FLORIDA · Caja 170 g', 'precio' => 8.50, 'stock' => 38, 'min' => 10, 'dias' => 420,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/36124232-184-184/20711320.jpg?v=639271571945730000',
            ],
            [
                'cat' => 'Conservas', 'codigo' => 'PV013', 'cb' => '7751002096577',
                'nombre' => 'Duraznos en Almíbar ARICA Lata 820g',
                'desc' => 'ARICA · Lata 820 g', 'precio' => 7.90, 'stock' => 25, 'min' => 6, 'dias' => 380,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/36400170-184-184/965773.jpg?v=639293137607330000',
            ],
            [
                'cat' => 'Conservas', 'codigo' => 'PV014', 'cb' => '7751002202551',
                'nombre' => "Durazno en Mitades BELL'S Lata 820g",
                'desc' => "BELL'S · Lata 820 g", 'precio' => 6.80, 'stock' => 30, 'min' => 8, 'dias' => 380,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/36415922-184-184/20255123.jpg?v=639316498131930000',
            ],
            [
                'cat' => 'Conservas', 'codigo' => 'PV015', 'cb' => '7751002091166',
                'nombre' => "Aceitunas en Conserva BELL'S Verdes Enteras Bolsa 250g",
                'desc' => "BELL'S · Bolsa 250 g", 'precio' => 7.19, 'stock' => 22, 'min' => 6, 'dias' => 210,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/412974-184-184/911666.jpg?v=637365792973800000',
            ],
            [
                'cat' => 'Conservas', 'codigo' => 'PV016', 'cb' => '7751002205682',
                'nombre' => "Filete de Atún en Agua BELL'S Lata 140g",
                'desc' => "BELL'S · Lata 140 g", 'precio' => 4.30, 'stock' => 44, 'min' => 12, 'dias' => 400,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/35462904-184-184/20568242.jpg?v=639289679465000000',
            ],

            // --- SNACKS Y GALLETAS (7) ---
            [
                'cat' => 'Snacks y Galletas', 'codigo' => 'PV017', 'cb' => '7751003200200',
                'nombre' => 'Galletas OREO Original Paquete 6un',
                'desc' => 'OREO · Paquete 6 unidades', 'precio' => 4.80, 'stock' => 46, 'min' => 12, 'dias' => 160,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/34815039-184-184/20020065.jpg?v=639161190510000000',
            ],
            [
                'cat' => 'Snacks y Galletas', 'codigo' => 'PV018', 'cb' => '7751003205672',
                'nombre' => 'Pastelito Minix Pingüino MARINELA Chocolate Caja 8un',
                'desc' => 'MARINELA · Caja 8 unidades', 'precio' => 10.90, 'stock' => 24, 'min' => 6, 'dias' => 90,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/34677975-184-184/20567252.jpg?v=639147407063100000',
            ],
            [
                'cat' => 'Snacks y Galletas', 'codigo' => 'PV019', 'cb' => '7751003202582',
                'nombre' => 'Galletas OREO Original Paquete 12un',
                'desc' => 'OREO · Paquete 12 unidades', 'precio' => 8.90, 'stock' => 34, 'min' => 8, 'dias' => 160,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/34815066-184-184/20258250.jpg?v=639259521586700000',
            ],
            [
                'cat' => 'Snacks y Galletas', 'codigo' => 'PV020', 'cb' => '7751003203856',
                'nombre' => 'Galletas OREO Cobertura White Caja 131.2g',
                'desc' => 'OREO · Caja 131.2 g', 'precio' => 6.30, 'stock' => 28, 'min' => 8, 'dias' => 150,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/32119454-184-184/20385601.jpg?v=639311295828800000',
            ],
            [
                'cat' => 'Snacks y Galletas', 'codigo' => 'PV021', 'cb' => '7751003201603',
                'nombre' => 'Frutos Secos VILLA NATURA Cocktail Premium Bolsa 150g',
                'desc' => 'VILLA NATURA · Bolsa 150 g', 'precio' => 8.00, 'stock' => 22, 'min' => 6, 'dias' => 180,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/2273455-184-184/20160317.jpg?v=639311373009630000',
            ],
            [
                'cat' => 'Snacks y Galletas', 'codigo' => 'PV022', 'cb' => '7751003205716',
                'nombre' => 'Mix Arándanos GRANUTS Doypack 160g',
                'desc' => 'GRANUTS · Doypack 160 g', 'precio' => 7.00, 'stock' => 26, 'min' => 6, 'dias' => 180,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/34478422-184-184/20571630.jpg?v=639311373302200000',
            ],
            [
                'cat' => 'Snacks y Galletas', 'codigo' => 'PV023', 'cb' => '7751003200793',
                'nombre' => "Pecanas Peladas BELL'S Táper 100g",
                'desc' => "BELL'S · Táper 100 g", 'precio' => 13.00, 'stock' => 18, 'min' => 5, 'dias' => 180,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/8125916-184-184/20079310.jpg?v=639311373941670000',
            ],

            // --- LÁCTEOS Y HUEVOS (10) ---
            [
                'cat' => 'Lácteos y Huevos', 'codigo' => 'PV024', 'cb' => '7751004206523',
                'nombre' => 'Yogurt Frutado con Arándano LAIVE Botella 800g',
                'desc' => 'LAIVE · Botella 800 g', 'precio' => 8.90, 'stock' => 24, 'min' => 6, 'dias' => 25,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/36583711-184-184/20652313.jpg?v=639286515900970000',
            ],
            [
                'cat' => 'Lácteos y Huevos', 'codigo' => 'PV025', 'cb' => '7751004202824',
                'nombre' => 'Mezcla Láctea IDEAL Cremosita Lata 390g Paquete 6un',
                'desc' => 'IDEAL · Sixpack Lata 390 g', 'precio' => 21.20, 'stock' => 30, 'min' => 8, 'dias' => 180,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/35081489-184-184/20282485.jpg?v=639177602476630000',
            ],
            [
                'cat' => 'Lácteos y Huevos', 'codigo' => 'PV026', 'cb' => '7751004206524',
                'nombre' => 'Yogurt Frutado con Fresa LAIVE Botella 800g',
                'desc' => 'LAIVE · Botella 800 g', 'precio' => 8.90, 'stock' => 26, 'min' => 6, 'dias' => 25,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/36583712-184-184/20652317.jpg?v=639286515915200000',
            ],
            [
                'cat' => 'Lácteos y Huevos', 'codigo' => 'PV027', 'cb' => '7751004206525',
                'nombre' => 'Yogurt Frutado con Piña LAIVE Botella 800g',
                'desc' => 'LAIVE · Botella 800 g', 'precio' => 8.90, 'stock' => 20, 'min' => 6, 'dias' => 25,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/35940988-184-184/20652316.jpg?v=639234445404430000',
            ],
            [
                'cat' => 'Lácteos y Huevos', 'codigo' => 'PV028', 'cb' => '7751004205690',
                'nombre' => 'Mezcla Láctea IDEAL Complejo B Lata 390g Paquete 6un',
                'desc' => 'IDEAL · Sixpack Lata 390 g', 'precio' => 21.50, 'stock' => 25, 'min' => 6, 'dias' => 180,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/35081679-184-184/20569049.jpg?v=639177614241270000',
            ],
            [
                'cat' => 'Lácteos y Huevos', 'codigo' => 'PV029', 'cb' => '7751004202954',
                'nombre' => 'Yogurt GLORIA Battimix Vainilla con Arroz Crujiente Bañado en Chocolate Vaso 146g',
                'desc' => 'GLORIA · Vaso 146 g', 'precio' => 3.00, 'stock' => 35, 'min' => 10, 'dias' => 20,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/36336928-184-184/20295425.jpg?v=639268160089830000',
            ],
            [
                'cat' => 'Lácteos y Huevos', 'codigo' => 'PV030', 'cb' => '7751004202955',
                'nombre' => 'Yogurt Battimix GLORIA Fresa con Bolitas de Chocolate Vaso 146g',
                'desc' => 'GLORIA · Vaso 146 g', 'precio' => 3.00, 'stock' => 35, 'min' => 10, 'dias' => 20,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/36336929-184-184/20295426.jpg?v=639268160095100000',
            ],
            [
                'cat' => 'Lácteos y Huevos', 'codigo' => 'PV031', 'cb' => '7751004202806',
                'nombre' => 'Mantequilla con Sal LAIVE Barra 180g',
                'desc' => 'LAIVE · Barra 180 g', 'precio' => 9.90, 'stock' => 22, 'min' => 6, 'dias' => 55,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/16382367-184-184/20280659.jpg?v=639135122404870000',
            ],
            [
                'cat' => 'Lácteos y Huevos', 'codigo' => 'PV032', 'cb' => '7751004203530',
                'nombre' => "Huevos Pardos BELL'S Bandeja 30un",
                'desc' => "BELL'S · Bandeja 30 unidades", 'precio' => 16.90, 'stock' => 24, 'min' => 6, 'dias' => 18,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/35642214-184-184/20353008.jpg?v=639219879539330000',
            ],
            [
                'cat' => 'Lácteos y Huevos', 'codigo' => 'PV033', 'cb' => '7751004201380',
                'nombre' => 'Huevos Pardos LA CALERA Paquete 30un',
                'desc' => 'LA CALERA · Paquete 30 unidades', 'precio' => 16.90, 'stock' => 26, 'min' => 6, 'dias' => 18,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/35462966-184-184/20138032.jpg?v=639207698534400000',
            ],

            // --- BEBIDAS (7) ---
            [
                'cat' => 'Bebidas', 'codigo' => 'PV034', 'cb' => '7751005203582',
                'nombre' => 'Rehidratante POWERADE Sabor a Mora Botella 600ml Paquete 6un',
                'desc' => 'POWERADE · Sixpack 600 ml', 'precio' => 10.90, 'stock' => 28, 'min' => 8, 'dias' => 180,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/27527035-184-184/20358275.jpg?v=638308178732300000',
            ],
            [
                'cat' => 'Bebidas', 'codigo' => 'PV035', 'cb' => '7751005201895',
                'nombre' => 'Gaseosa SCHWEPPES Ginger Ale Botella 1.5L Two Pack',
                'desc' => 'SCHWEPPES · Two Pack 1.5 L', 'precio' => 9.90, 'stock' => 22, 'min' => 6, 'dias' => 160,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/29320810-184-184/20189584.jpg?v=638591621668400000',
            ],
            [
                'cat' => 'Bebidas', 'codigo' => 'PV036', 'cb' => '7751005200634',
                'nombre' => 'Agua Mineral SAN MATEO Sin Gas Bidón 7L',
                'desc' => 'SAN MATEO · Bidón 7 L', 'precio' => 8.20, 'stock' => 32, 'min' => 8, 'dias' => 300,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/36302740-184-184/20063486.jpg?v=639264187618330000',
            ],
            [
                'cat' => 'Bebidas', 'codigo' => 'PV037', 'cb' => '7751005094508',
                'nombre' => 'Agua de Mesa SAN LUIS Sin Gas Bidón 7L',
                'desc' => 'SAN LUIS · Bidón 7 L', 'precio' => 6.50, 'stock' => 36, 'min' => 10, 'dias' => 300,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/36302698-184-184/945088.jpg?v=639264187438400000',
            ],
            [
                'cat' => 'Bebidas', 'codigo' => 'PV038', 'cb' => '7751005011827',
                'nombre' => 'Agua de Mesa CIELO sin Gas Bidón 7L',
                'desc' => 'CIELO · Bidón 7 L', 'precio' => 6.79, 'stock' => 34, 'min' => 10, 'dias' => 300,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/36726820-184-184/118275.jpg?v=639293245750200000',
            ],
            [
                'cat' => 'Bebidas', 'codigo' => 'PV039', 'cb' => '7751005201366',
                'nombre' => 'Gaseosa INCA KOLA sin Azúcar Botella 300ml Paquete 6un',
                'desc' => 'INCA KOLA · Sixpack 300 ml', 'precio' => 9.50, 'stock' => 38, 'min' => 10, 'dias' => 150,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/36302852-184-184/20136609.jpg?v=639264188072770000',
            ],
            [
                'cat' => 'Bebidas', 'codigo' => 'PV040', 'cb' => '7751005201367',
                'nombre' => 'Gaseosa COCA COLA sin Azúcar Botella 300ml Paquete 6un',
                'desc' => 'COCA-COLA · Sixpack 300 ml', 'precio' => 9.50, 'stock' => 38, 'min' => 10, 'dias' => 150,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/36302844-184-184/20136607.jpg?v=639264188033830000',
            ],

            // --- DESAYUNOS Y PANADERÍA (7) ---
            [
                'cat' => 'Desayunos y Panadería', 'codigo' => 'PV041', 'cb' => '7751006202383',
                'nombre' => 'Cereal en Barra DYFFERENT Mantequilla de Maní Caja 175g',
                'desc' => 'DYFFERENT · Caja 175 g', 'precio' => 10.60, 'stock' => 20, 'min' => 5, 'dias' => 180,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/34359707-184-184/20238344.jpg?v=639125042389330000',
            ],
            [
                'cat' => 'Desayunos y Panadería', 'codigo' => 'PV042', 'cb' => '7751006206312',
                'nombre' => 'Café Instantáneo ALTOMAYO Gourmet Doypack 140g',
                'desc' => 'ALTOMAYO · Doypack 140 g', 'precio' => 25.50, 'stock' => 22, 'min' => 6, 'dias' => 300,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/34448378-184-184/20631235.jpg?v=639141130815070000',
            ],
            [
                'cat' => 'Desayunos y Panadería', 'codigo' => 'PV043', 'cb' => '7751006202512',
                'nombre' => 'Avena QUAKER Tradicional Bolsa 900g',
                'desc' => 'QUAKER · Bolsa 900 g', 'precio' => 11.90, 'stock' => 30, 'min' => 8, 'dias' => 220,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/34359769-184-184/20251263.jpg?v=639125043115100000',
            ],
            [
                'cat' => 'Desayunos y Panadería', 'codigo' => 'PV044', 'cb' => '7751006202097',
                'nombre' => 'Avena QUAKER Tradicional Bolsa 500g',
                'desc' => 'QUAKER · Bolsa 500 g', 'precio' => 6.90, 'stock' => 36, 'min' => 10, 'dias' => 220,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/34359020-184-184/20209713.jpg?v=639125037297000000',
            ],
            [
                'cat' => 'Desayunos y Panadería', 'codigo' => 'PV045', 'cb' => '7751006014472',
                'nombre' => 'Panetón GLORIA Lata 900g',
                'desc' => 'GLORIA · Lata coleccionable 900 g', 'precio' => 31.20, 'stock' => 18, 'min' => 5, 'dias' => 120,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/32809723-162-162/144729.jpg?v=638974482824200000',
            ],
            [
                'cat' => 'Desayunos y Panadería', 'codigo' => 'PV046', 'cb' => '7751006014476',
                'nombre' => 'Panetón GLORIA Caja 900g',
                'desc' => 'GLORIA · Caja 900 g', 'precio' => 22.40, 'stock' => 24, 'min' => 6, 'dias' => 120,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/36154682-162-162/144726.jpg?v=639250971333700000',
            ],
            [
                'cat' => 'Desayunos y Panadería', 'codigo' => 'PV047', 'cb' => '7751006202376',
                'nombre' => 'Mini Panetón GLORIA Bolsa 80g',
                'desc' => 'GLORIA · Bolsa individual 80 g', 'precio' => 3.00, 'stock' => 42, 'min' => 10, 'dias' => 90,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/36244619-162-162/20237632.jpg?v=639258602843500000',
            ],

            // --- LIMPIEZA (7) ---
            [
                'cat' => 'Limpieza', 'codigo' => 'PV048', 'cb' => '7751007202539',
                'nombre' => 'Suavizante DOWNY Floral Botella 700ml',
                'desc' => 'DOWNY · Botella 700 ml', 'precio' => 10.49, 'stock' => 26, 'min' => 6, 'dias' => null,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/35462664-184-184/20253999.jpg?v=639207697472300000',
            ],
            [
                'cat' => 'Limpieza', 'codigo' => 'PV049', 'cb' => '7751007201067',
                'nombre' => 'Ambientador en Aerosol GLADE Campos de Lavanda Frasco 400ml',
                'desc' => 'GLADE · Aerosol 400 ml', 'precio' => 10.59, 'stock' => 22, 'min' => 6, 'dias' => null,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/34330366-184-184/20106791.jpg?v=639124897470670000',
            ],
            [
                'cat' => 'Limpieza', 'codigo' => 'PV050', 'cb' => '7751007201283',
                'nombre' => 'Detergente Líquido Concentrado ARIEL Limpieza Profunda Frasco 3L',
                'desc' => 'ARIEL · Frasco 3 L', 'precio' => 58.90, 'stock' => 16, 'min' => 4, 'dias' => null,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/36771020-184-184/20128351.jpg?v=639295831190300000',
            ],
            [
                'cat' => 'Limpieza', 'codigo' => 'PV051', 'cb' => '7751007205400',
                'nombre' => 'Detergente en Polvo ACE con Toque de DOWNY Limpieza Completa Bolsa 700g',
                'desc' => 'ACE · Bolsa 700 g', 'precio' => 13.19, 'stock' => 30, 'min' => 8, 'dias' => null,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/36303542-184-184/20540087.jpg?v=639264190937130000',
            ],
            [
                'cat' => 'Limpieza', 'codigo' => 'PV052', 'cb' => '7751007207164',
                'nombre' => 'Lejía SAPOLIO Original Botella 4.5Kg',
                'desc' => 'SAPOLIO · Galonera 4.5 Kg', 'precio' => 11.40, 'stock' => 28, 'min' => 8, 'dias' => null,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/36727082-184-184/20716409.jpg?v=639293246814700000',
            ],
            [
                'cat' => 'Limpieza', 'codigo' => 'PV053', 'cb' => '7751007207154',
                'nombre' => 'Papel Higiénico BOREAL Naranja Paquete 40un',
                'desc' => 'BOREAL · Plancha 40 rollos', 'precio' => 17.90, 'stock' => 25, 'min' => 6, 'dias' => null,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/36871950-184-184/20715438.jpg?v=639307164604370000',
            ],
            [
                'cat' => 'Limpieza', 'codigo' => 'PV054', 'cb' => '7751007010944',
                'nombre' => 'Paño SCOTCH-BRITE Súper Absorbente Paquete 4un',
                'desc' => 'SCOTCH-BRITE · Paquete 4 unidades', 'precio' => 10.90, 'stock' => 24, 'min' => 6, 'dias' => null,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/31823095-184-184/109443.jpg?v=638896086389900000',
            ],

            // --- CUIDADO PERSONAL (6) ---
            [
                'cat' => 'Cuidado Personal', 'codigo' => 'PV055', 'cb' => '7751008001634',
                'nombre' => 'Pack HERBAL ESSENCES: Shampoo Pitahaya 400ml + Perfume 90ml',
                'desc' => 'HERBAL ESSENCES · Pack Shampoo + Perfume', 'precio' => 61.90, 'stock' => 14, 'min' => 4, 'dias' => null,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/36971135-184-184/K0000016346.jpg?v=639313266478370000',
            ],
            [
                'cat' => 'Cuidado Personal', 'codigo' => 'PV056', 'cb' => '7751008202002',
                'nombre' => 'Gel para Hombre EGO Attraction Pote 110ml',
                'desc' => 'EGO · Pote 110 ml', 'precio' => 5.80, 'stock' => 30, 'min' => 8, 'dias' => null,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/393532-184-184/20200259.jpg?v=637339184069130000',
            ],
            [
                'cat' => 'Cuidado Personal', 'codigo' => 'PV057', 'cb' => '7751008205671',
                'nombre' => 'Acondicionador HERBAL ESSENCES Suavidad Rosa Mosqueta Frasco 865ml',
                'desc' => 'HERBAL ESSENCES · Frasco 865 ml', 'precio' => 61.90, 'stock' => 15, 'min' => 4, 'dias' => null,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/36148440-184-184/20567144.jpg?v=639250230717000000',
            ],
            [
                'cat' => 'Cuidado Personal', 'codigo' => 'PV058', 'cb' => '7751008001529',
                'nombre' => 'Pack Toallas Higiénicas NOSOTRAS Buenas Noches Nocturna Paquete 30un x 2un',
                'desc' => 'NOSOTRAS · Bipaquetón 60 unidades', 'precio' => 30.80, 'stock' => 20, 'min' => 5, 'dias' => null,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/34269940-184-184/K0000015292.jpg?v=639118762860930000',
            ],
            [
                'cat' => 'Cuidado Personal', 'codigo' => 'PV059', 'cb' => '7751008200875',
                'nombre' => 'Protectores Diarios NOSOTRAS Multiestilo Paquete 150un',
                'desc' => 'NOSOTRAS · Caja 150 unidades', 'precio' => 15.10, 'stock' => 26, 'min' => 6, 'dias' => null,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/35462999-184-184/20087552.jpg?v=639207698664570000',
            ],
            [
                'cat' => 'Cuidado Personal', 'codigo' => 'PV060', 'cb' => '7751008201267',
                'nombre' => 'Pasta Dental ORAL-B Complete 4en1 Tubo 80g Paquete 3un',
                'desc' => 'ORAL-B · Tripack 80 g', 'precio' => 12.50, 'stock' => 34, 'min' => 8, 'dias' => null,
                'img' => 'https://plazavea.vteximg.com.br/arquivos/ids/34333004-184-184/20126708.jpg?v=639124915414170000',
            ],
        ];

        $codigosPlazaVea = array_column($productos, 'codigo');

        // 3. Desactivar catálogo genérico previo sin borrar filas históricas referenciadas en ventas/pedidos
        DB::table('productos')
            ->whereNotIn('codigo', $codigosPlazaVea)
            ->update(['activo' => false, 'updated_at' => $ahora]);

        // 4. Insertar o actualizar los 60 productos de Plaza Vea con sus precios e imágenes reales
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

            if ($tieneImagenUrl) {
                $datos['imagen_url'] = $p['img'];
            }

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
