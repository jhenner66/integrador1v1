<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_and_root_endpoints_return_ok_and_security_headers(): void
    {
        $root = $this->get('/');
        $root->assertStatus(200)
            ->assertJson(['status' => 'ok'])
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $health = $this->getJson('/api/health');
        $health->assertStatus(200)
            ->assertJsonStructure(['status', 'app', 'timestamp']);
    }

    public function test_staff_can_login_access_me_and_logout(): void
    {
        $admin = Usuario::create([
            'nombre' => 'Admin Test',
            'email' => 'admin@test.com',
            'password' => Hash::make('Secret123!'),
            'rol' => 'administrador',
            'activo' => true,
        ]);

        $login = $this->postJson('/api/login', [
            'email' => 'admin@test.com',
            'password' => 'Secret123!',
        ]);

        $login->assertStatus(200)->assertJsonStructure(['token', 'usuario']);
        $token = $login->json('token');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/me')
            ->assertStatus(200)
            ->assertJsonPath('email', 'admin@test.com');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/logout')
            ->assertStatus(200);

        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/me')
            ->assertStatus(401);
    }

    public function test_cliente_cannot_login_through_staff_endpoint(): void
    {
        $reg = $this->postJson('/api/registro-cliente', [
            'dni' => '71234567',
            'nombre' => 'Cliente Web',
        ]);
        $reg->assertStatus(201);

        $emailCliente = $reg->json('usuario.email');
        $clienteModel = Usuario::where('dni', '71234567')->firstOrFail();
        $this->assertFalse(Hash::check('71234567', $clienteModel->password));

        $this->postJson('/api/login', [
            'email' => $emailCliente,
            'password' => '71234567',
        ])->assertStatus(403);
    }

    public function test_disabled_user_cannot_login_and_existing_token_is_rejected(): void
    {
        $vendedor = Usuario::create([
            'nombre' => 'Vendedor',
            'email' => 'vendedor@test.com',
            'password' => Hash::make('Clave1234!'),
            'rol' => 'vendedor',
            'activo' => true,
        ]);

        $token = $vendedor->createToken('test')->plainTextToken;

        $vendedor->update(['activo' => false]);

        $this->postJson('/api/login', [
            'email' => 'vendedor@test.com',
            'password' => 'Clave1234!',
        ])->assertStatus(403);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/me')
            ->assertStatus(403);

        $this->assertDatabaseCount('personal_access_tokens', 0);

        $clienteInactivo = Usuario::create([
            'nombre' => 'Cliente Inactivo',
            'email' => '87654321@cliente.dtodo.com',
            'password' => Hash::make('random'),
            'rol' => 'cliente',
            'dni' => '87654321',
            'activo' => false,
        ]);

        $this->postJson('/api/login-cliente', ['dni' => $clienteInactivo->dni])
            ->assertStatus(403);
    }

    public function test_cliente_registro_validates_dni_and_allows_login_cliente(): void
    {
        $this->postJson('/api/registro-cliente', [
            'dni' => 'abc',
            'nombre' => 'Invalido',
        ])->assertStatus(422);

        $this->postJson('/api/registro-cliente', [
            'dni' => '76543210',
            'nombre' => 'María López',
        ])->assertStatus(201)
            ->assertJsonPath('usuario.rol', 'cliente');

        $this->postJson('/api/login-cliente', [
            'dni' => '76543210',
        ])->assertStatus(200)
            ->assertJsonStructure(['token', 'usuario']);
    }

    public function test_user_can_update_profile_without_escalating_role(): void
    {
        $vendedor = Usuario::create([
            'nombre' => 'Juan Vendedor',
            'email' => 'juan@test.com',
            'password' => Hash::make('Clave1234!'),
            'rol' => 'vendedor',
            'activo' => true,
        ]);

        $token = $vendedor->createToken('test')->plainTextToken;

        $res = $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson('/api/me', [
                'nombre' => 'Juan Actualizado',
                'dni' => '44556677',
                'rol' => 'administrador',
                'activo' => false,
            ]);

        $res->assertStatus(200)
            ->assertJsonPath('nombre', 'Juan Actualizado')
            ->assertJsonPath('dni', '44556677')
            ->assertJsonPath('rol', 'vendedor')
            ->assertJsonPath('activo', true);
    }

    public function test_staff_can_change_password_and_other_tokens_are_revoked(): void
    {
        $almacen = Usuario::create([
            'nombre' => 'Almacen User',
            'email' => 'almacen@test.com',
            'password' => Hash::make('OldPass123'),
            'rol' => 'almacen',
            'activo' => true,
        ]);

        $tokenViejo = $almacen->createToken('sesion-vieja')->plainTextToken;
        $tokenActual = $almacen->createToken('sesion-actual')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$tokenActual)
            ->putJson('/api/me/password', [
                'password_actual' => 'WrongPass1',
                'password' => 'NewPass123',
                'password_confirmation' => 'NewPass123',
            ])->assertStatus(422);

        $this->withHeader('Authorization', 'Bearer '.$tokenActual)
            ->putJson('/api/me/password', [
                'password_actual' => 'OldPass123',
                'password' => 'NewPass123',
                'password_confirmation' => 'NewPass123',
            ])->assertStatus(200);

        $this->assertDatabaseCount('personal_access_tokens', 1);

        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$tokenViejo)
            ->getJson('/api/me')
            ->assertStatus(401);

        $this->postJson('/api/login', [
            'email' => 'almacen@test.com',
            'password' => 'NewPass123',
        ])->assertStatus(200);
    }

    public function test_login_rate_limiter_returns_429(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/login', [
                'email' => 'brute@test.com',
                'password' => 'wrong',
            ])->assertStatus(401);
        }

        $this->postJson('/api/login', [
            'email' => 'brute@test.com',
            'password' => 'wrong',
        ])->assertStatus(429);
    }
}
