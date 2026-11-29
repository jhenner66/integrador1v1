<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\AuthController;
use App\Models\HistorialUsuario;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_prueba_05_cabeceras_http_csp_e_inyeccion_sql(): void
    {
        $health = $this->getJson('/api/health');
        $health->assertStatus(200)
            ->assertHeader('Content-Security-Policy', "default-src 'none'; frame-ancestors 'none'; base-uri 'none'")
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY');

        // Intento de SQL Injection en login es rechazado de forma segura sin error 500
        $sqli = $this->postJson('/api/login', [
            'email' => "' OR '1'='1",
            'password' => "' OR '1'='1",
        ]);
        $sqli->assertStatus(422);
    }
}
