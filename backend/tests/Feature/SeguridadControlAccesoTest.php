<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\AuthController;
use App\Models\EventoSeguridad;
use App\Models\HistorialUsuario;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SeguridadControlAccesoTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Usuario::create([
            'nombre' => 'Administrador Seguridad',
            'email' => 'admin.seguridad@dtodo.com',
            'password' => Hash::make('AdminSegura2026'),
            'rol' => 'administrador',
            'activo' => true,
        ]);
    }

    private function obtenerCaptchaValido(): array
    {
        $res = $this->getJson('/api/seguridad/captcha');
        $res->assertStatus(200)->assertJsonStructure(['captcha_svg', 'captcha_token']);

        $token = (string) $res->json('captcha_token');
        $payload = AuthController::decodificarTokenCaptcha($token);

        return [
            'token' => $token,
            'codigo' => (string) $payload['code'],
            'svg' => (string) $res->json('captcha_svg'),
        ];
    }

    public function test_prueba_01_validacion_codigo_captcha_incorrecto_y_antireplay(): void
    {
        $captcha = $this->obtenerCaptchaValido();
        $this->assertStringStartsWith('data:image/svg+xml', $captcha['svg']);

        // Credenciales válidas pero código captcha erróneo -> rechaza con 422 antes de autenticar
        $resInvalido = $this->postJson('/api/login', [
            'email' => $this->admin->email,
            'password' => 'AdminSegura2026',
            'rol' => 'administrador',
            'captcha_token' => $captcha['token'],
            'captcha_codigo' => '00000',
        ]);

        $resInvalido->assertStatus(422)
            ->assertJson([
                'code' => 'CAPTCHA_INVALIDO',
                'title' => 'Código incorrecto',
            ]);

        // Nuevo captcha con código correcto -> autentica con 200
        $captcha2 = $this->obtenerCaptchaValido();
        $resOk = $this->postJson('/api/login', [
            'email' => $this->admin->email,
            'password' => 'AdminSegura2026',
            'rol' => 'administrador',
            'captcha_token' => $captcha2['token'],
            'captcha_codigo' => strtolower($captcha2['codigo']),
        ]);
        $resOk->assertStatus(200)->assertJsonStructure(['token', 'usuario']);

        // Intento de reutilizar exactamente el mismo token captcha (anti-replay) -> 422
        $resReplay = $this->postJson('/api/login', [
            'email' => $this->admin->email,
            'password' => 'AdminSegura2026',
            'rol' => 'administrador',
            'captcha_token' => $captcha2['token'],
            'captcha_codigo' => $captcha2['codigo'],
        ]);
        $resReplay->assertStatus(422)->assertJsonPath('code', 'CAPTCHA_INVALIDO');
    }

    public function test_prueba_02_deteccion_credenciales_y_rol_incorrecto_con_conteo_de_intentos(): void
    {
        // Intento 1: contraseña incorrecta
        $c1 = $this->obtenerCaptchaValido();
        $r1 = $this->postJson('/api/login', [
            'email' => $this->admin->email,
            'password' => 'ClaveErronea1',
            'rol' => 'administrador',
            'captcha_token' => $c1['token'],
            'captcha_codigo' => $c1['codigo'],
        ]);

        $r1->assertStatus(401)
            ->assertJson([
                'code' => 'CREDENCIALES_INVALIDAS',
                'title' => 'Acceso denegado',
                'intentos_fallidos' => 1,
                'intentos_restantes' => 2,
            ]);

        // Intento 2: contraseña correcta pero rol seleccionado distinto ('vendedor' en vez de 'administrador')
        $c2 = $this->obtenerCaptchaValido();
        $r2 = $this->postJson('/api/login', [
            'email' => $this->admin->email,
            'password' => 'AdminSegura2026',
            'rol' => 'vendedor',
            'captcha_token' => $c2['token'],
            'captcha_codigo' => $c2['codigo'],
        ]);

        $r2->assertStatus(401)
            ->assertJson([
                'code' => 'CREDENCIALES_INVALIDAS',
                'title' => 'Acceso denegado',
                'intentos_fallidos' => 2,
                'intentos_restantes' => 1,
            ]);
    }

    public function test_prueba_03_bloqueo_temporal_60s_al_tercer_intento_fallido(): void
    {
        for ($i = 1; $i <= 2; $i++) {
            $c = $this->obtenerCaptchaValido();
            $this->postJson('/api/login', [
                'email' => $this->admin->email,
                'password' => 'Incorrecta'.$i,
                'rol' => 'administrador',
                'captcha_token' => $c['token'],
                'captcha_codigo' => $c['codigo'],
            ])->assertStatus(401);
        }

        // 3.er intento fallido activa bloqueo de 60 segundos
        $c3 = $this->obtenerCaptchaValido();
        $r3 = $this->postJson('/api/login', [
            'email' => $this->admin->email,
            'password' => 'Incorrecta3',
            'rol' => 'administrador',
            'captcha_token' => $c3['token'],
            'captcha_codigo' => $c3['codigo'],
        ]);

        $r3->assertStatus(429)
            ->assertJson([
                'code' => 'CUENTA_BLOQUEADA',
                'bloqueado' => true,
                'intentos_fallidos' => 3,
                'segundos_restantes' => 60,
            ]);

        // Durante el bloqueo, incluso la contraseña y rol correctos son rechazados con 429
        $c4 = $this->obtenerCaptchaValido();
        $this->postJson('/api/login', [
            'email' => $this->admin->email,
            'password' => 'AdminSegura2026',
            'rol' => 'administrador',
            'captcha_token' => $c4['token'],
            'captcha_codigo' => $c4['codigo'],
        ])->assertStatus(429)
            ->assertJsonPath('code', 'CUENTA_BLOQUEADA');

        $this->assertTrue(
            HistorialUsuario::where('id_usuario', $this->admin->id_usuario)
                ->where('accion', 'Bloqueo temporal de cuenta')
                ->exists()
        );
    }

    public function test_prueba_04_restablecer_contrasena_y_desbloquear_cuenta(): void
    {
        $tokenPrevio = $this->admin->createToken('token-previo')->plainTextToken;

        // Provocar bloqueo de 3 intentos
        for ($i = 1; $i <= 3; $i++) {
            $this->postJson('/api/login', [
                'email' => $this->admin->email,
                'password' => 'Fallo'.$i,
                'rol' => 'administrador',
            ]);
        }

        // Rechaza código corporativo inválido
        $this->postJson('/api/seguridad/desbloquear-cuenta', [
            'email' => $this->admin->email,
            'codigo_seguridad' => 'CODIGO-FALSO',
            'password' => 'NuevaClave2026',
            'password_confirmation' => 'NuevaClave2026',
        ])->assertStatus(403);

        // Rechaza contraseñas que no coinciden o débiles
        $this->postJson('/api/seguridad/desbloquear-cuenta', [
            'email' => $this->admin->email,
            'codigo_seguridad' => 'DTODO-2026',
            'password' => 'NuevaClave2026',
            'password_confirmation' => 'OtraClave2026',
        ])->assertStatus(422);

        $this->postJson('/api/seguridad/desbloquear-cuenta', [
            'email' => $this->admin->email,
            'codigo_seguridad' => 'DTODO-2026',
            'password' => '12345678',
            'password_confirmation' => '12345678',
        ])->assertStatus(422);

        // Desbloqueo y cambio exitoso con código válido
        $resUnlock = $this->postJson('/api/seguridad/desbloquear-cuenta', [
            'email' => $this->admin->email,
            'codigo_seguridad' => 'DTODO-2026',
            'password' => 'NuevaClave2026',
            'password_confirmation' => 'NuevaClave2026',
        ]);
        $resUnlock->assertStatus(200);

        // Sesiones anteriores revocadas
        $this->withHeader('Authorization', 'Bearer '.$tokenPrevio)
            ->getJson('/api/me')
            ->assertStatus(401);

        // Puede iniciar sesión de inmediato sin esperar 60s con la nueva contraseña
        $this->app['auth']->forgetGuards();
        $c = $this->obtenerCaptchaValido();
        $this->postJson('/api/login', [
            'email' => $this->admin->email,
            'password' => 'NuevaClave2026',
            'rol' => 'administrador',
            'captcha_token' => $c['token'],
            'captcha_codigo' => $c['codigo'],
        ])->assertStatus(200);

        $this->assertTrue(
            HistorialUsuario::where('id_usuario', $this->admin->id_usuario)
                ->where('accion', 'Restablecimiento y desbloqueo')
                ->exists()
        );
    }

    public function test_prueba_05_cabeceras_http_csp_e_inyeccion_sql_en_correo(): void
    {
        $health = $this->getJson('/api/health');
        $health->assertStatus(200)
            ->assertHeader('Content-Security-Policy', "default-src 'none'; frame-ancestors 'none'; base-uri 'none'")
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY');

        // Intento de SQL Injection en correo es rechazado de forma segura con 422
        $sqli = $this->postJson('/api/login', [
            'email' => "' OR '1'='1",
            'password' => "' OR '1'='1",
        ]);
        $sqli->assertStatus(422)
            ->assertJsonPath('sqli_rechazado', true);
    }

    public function test_prueba_06_inyeccion_sql_en_contrasena_login_es_rechazada_como_texto_plano(): void
    {
        $c = $this->obtenerCaptchaValido();
        $res = $this->postJson('/api/login', [
            'email' => $this->admin->email,
            'password' => "' OR '1'='1' --",
            'rol' => 'administrador',
            'captcha_token' => $c['token'],
            'captcha_codigo' => $c['codigo'],
        ]);

        $res->assertStatus(401)
            ->assertJson([
                'code' => 'CREDENCIALES_INVALIDAS',
                'submensaje' => 'Se ha rechazado el acceso.',
                'sqli_rechazado' => true,
                'intentos_fallidos' => 1,
            ]);

        $this->assertSame(1, $this->admin->fresh()->intentos_fallidos);
        $this->assertTrue(
            EventoSeguridad::where('tipo_evento', 'Intento de Inyección SQL rechazado')
                ->where('nivel', 'ERROR')
                ->exists()
        );
    }

    public function test_prueba_14_proteccion_contra_ataques_xss_en_login_y_entradas(): void
    {
        // 1. Intento de XSS en el campo contraseña de login
        $c = $this->obtenerCaptchaValido();
        $resLogin = $this->postJson('/api/login', [
            'email' => $this->admin->email,
            'password' => "<script>alert('XSS')</script>",
            'rol' => 'administrador',
            'captcha_token' => $c['token'],
            'captcha_codigo' => $c['codigo'],
        ]);

        $resLogin->assertStatus(401)
            ->assertHeader('X-XSS-Neutralized', '1')
            ->assertJson([
                'xss_neutralizado' => true,
                'xss_mensaje' => 'El contenido se muestra como texto seguro, sin ejecutar código malicioso.',
            ]);

        $this->assertTrue(
            EventoSeguridad::where('tipo_evento', 'Intento de ataque XSS bloqueado')
                ->where('nivel', 'WARN')
                ->exists()
        );

        // 2. Intento de XSS al guardar un registro en el sistema (Categorías)
        $tokenAdmin = $this->admin->createToken('test-xss')->plainTextToken;
        $resCat = $this->withHeader('Authorization', 'Bearer '.$tokenAdmin)
            ->postJson('/api/categorias', [
                'nombre' => 'Bebidas Especiales',
                'descripcion' => "<script>alert('XSS')</script>",
            ]);

        $resCat->assertStatus(201)
            ->assertHeader('X-XSS-Neutralized', '1');

        $this->assertTrue(
            EventoSeguridad::where('tipo_evento', 'Intento de ataque XSS neutralizado')
                ->where('modulo', 'proteccion-xss')
                ->exists()
        );
    }

    public function test_prueba_17_verificacion_cifrado_contrasenas_y_columnas_seguridad_en_bd(): void
    {
        // 1. Comprobar almacenamiento crudo en BD: hash Bcrypt ($2y$), nunca texto plano
        $filaCruda = DB::table('usuarios')->where('id_usuario', $this->admin->id_usuario)->first();
        $this->assertNotNull($filaCruda);
        $this->assertNotSame('AdminSegura2026', $filaCruda->password);
        $this->assertStringStartsWith('$2y$', $filaCruda->password);
        $this->assertTrue(Hash::check('AdminSegura2026', $filaCruda->password));
        $this->assertArrayNotHasKey('password', $this->admin->toArray());

        // 2. Comprobar persistencia de intentos_fallidos y bloqueado_hasta en tabla usuarios
        for ($i = 1; $i <= 3; $i++) {
            $this->postJson('/api/login', [
                'email' => $this->admin->email,
                'password' => 'ClaveIncorrecta'.$i,
                'rol' => 'administrador',
            ]);
        }

        $adminBloqueado = $this->admin->fresh();
        $this->assertSame(3, $adminBloqueado->intentos_fallidos);
        $this->assertNotNull($adminBloqueado->bloqueado_hasta);
        $this->assertTrue($adminBloqueado->bloqueado_hasta->isFuture());

        // 3. Consultar endpoint de verificación de cifrado como Administrador
        $tokenAdmin = $this->admin->createToken('audit-token')->plainTextToken;
        $resAudit = $this->withHeader('Authorization', 'Bearer '.$tokenAdmin)
            ->getJson('/api/auditoria/seguridad');

        $resAudit->assertStatus(200)
            ->assertJsonPath('resumen.todas_cifradas_bcrypt', true)
            ->assertJsonPath('resumen.cuentas_bloqueadas', 1);

        $registroAdmin = collect($resAudit->json('verificacion_cifrado'))
            ->firstWhere('email', $this->admin->email);

        $this->assertNotNull($registroAdmin);
        $this->assertSame('Bcrypt (Blowfish)', $registroAdmin['algoritmo_hash']);
        $this->assertFalse($registroAdmin['en_texto_plano']);
        $this->assertTrue($registroAdmin['estado_activo']);
        $this->assertSame(3, $registroAdmin['intentos_fallidos']);
        $this->assertTrue($registroAdmin['bloqueo_activo']);
    }

    public function test_prueba_24_registro_de_eventos_de_seguridad_y_consola_supervision(): void
    {
        // Generar intentos fallidos, bloqueo temporal, desbloqueo y acceso exitoso
        for ($i = 1; $i <= 3; $i++) {
            $c = $this->obtenerCaptchaValido();
            $this->postJson('/api/login', [
                'email' => $this->admin->email,
                'password' => 'IntentoFallido'.$i,
                'rol' => 'administrador',
                'captcha_token' => $c['token'],
                'captcha_codigo' => $c['codigo'],
            ]);
        }

        $this->postJson('/api/seguridad/desbloquear-cuenta', [
            'email' => $this->admin->email,
            'codigo_seguridad' => 'DTODO-2026',
            'password' => 'AdminRecuperada2026',
            'password_confirmation' => 'AdminRecuperada2026',
        ])->assertStatus(200);

        $cOk = $this->obtenerCaptchaValido();
        $resOk = $this->postJson('/api/login', [
            'email' => $this->admin->email,
            'password' => 'AdminRecuperada2026',
            'rol' => 'administrador',
            'captcha_token' => $cOk['token'],
            'captcha_codigo' => $cOk['codigo'],
        ]);
        $resOk->assertStatus(200);
        $token = (string) $resOk->json('token');

        $resSeguridad = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/auditoria/seguridad');

        $resSeguridad->assertStatus(200)
            ->assertJsonStructure([
                'resumen' => ['total_eventos', 'info', 'warn', 'error'],
                'eventos' => ['data'],
                'consola_logs',
                'verificacion_cifrado',
            ]);

        $this->assertGreaterThanOrEqual(5, $resSeguridad->json('resumen.total_eventos'));
        $this->assertGreaterThanOrEqual(1, $resSeguridad->json('resumen.info'));
        $this->assertGreaterThanOrEqual(2, $resSeguridad->json('resumen.warn'));
        $this->assertGreaterThanOrEqual(1, $resSeguridad->json('resumen.error'));

        $lineasConsola = collect($resSeguridad->json('consola_logs'))->pluck('linea')->implode("\n");
        $this->assertStringContainsString('SecurityEventLogger', $lineasConsola);
        $this->assertStringContainsString('Intento fallido de acceso', $lineasConsola);
        $this->assertStringContainsString('Bloqueo temporal de cuenta', $lineasConsola);
        $this->assertStringContainsString('Inicio de sesión', $lineasConsola);

        // Rol no administrador tiene prohibido acceder al panel de seguridad (403)
        $vendedor = Usuario::create([
            'nombre' => 'Vendedor Prueba',
            'email' => 'vendedor.seg@dtodo.com',
            'password' => Hash::make('Vendedor2026'),
            'rol' => 'vendedor',
            'activo' => true,
        ]);
        $tokenVendedor = $vendedor->createToken('vend-token')->plainTextToken;

        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$tokenVendedor)
            ->getJson('/api/auditoria/seguridad')
            ->assertStatus(403);
    }

    public function test_prueba_sesion_15_minutos_renovacion_y_expiracion_automatica(): void
    {
        $c = $this->obtenerCaptchaValido();
        $login = $this->postJson('/api/login', [
            'email' => $this->admin->email,
            'password' => 'AdminSegura2026',
            'rol' => 'administrador',
            'captcha_token' => $c['token'],
            'captcha_codigo' => $c['codigo'],
        ]);

        $login->assertStatus(200)
            ->assertJsonPath('sesion.duracion_minutos', 15)
            ->assertJsonPath('sesion.gracia_minutos', 5)
            ->assertJsonPath('sesion.aviso_en_segundos', 900)
            ->assertJsonPath('sesion.cierre_en_segundos', 1200);

        $tokenInicial = (string) $login->json('token');

        // En el minuto 16 (pasados los 15m de sesión y dentro de los 5m de confirmación), puede renovar
        $this->travel(16)->minutes();
        $this->app['auth']->forgetGuards();

        $renovar = $this->withHeader('Authorization', 'Bearer '.$tokenInicial)
            ->postJson('/api/sesion/renovar');

        $renovar->assertStatus(200)
            ->assertJsonStructure(['token', 'usuario', 'sesion']);

        $nuevoToken = (string) $renovar->json('token');
        $this->assertNotSame($tokenInicial, $nuevoToken);

        // El token anterior queda revocado inmediatamente
        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$tokenInicial)
            ->getJson('/api/me')
            ->assertStatus(401);

        // Si transcurren más de 20 minutos (15m + 5m sin confirmar), el token expira automáticamente
        $this->travel(21)->minutes();
        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$nuevoToken)
            ->getJson('/api/me')
            ->assertStatus(401);
    }
}
