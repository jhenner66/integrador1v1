<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Usuario;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required|string',
            'rol' => 'nullable|in:administrador,vendedor,almacen',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $usuario = Usuario::where('email', $request->email)->first();

        if ($usuario && $usuario->rol === 'cliente') {
            return response()->json([
                'message' => 'Esta cuenta es de cliente. Ingresa desde el acceso para clientes.',
            ], 403);
        }

        if (!$usuario || !Hash::check($request->password, $usuario->password)) {
            return response()->json(['message' => 'Credenciales incorrectas.'], 401);
        }

        if (!$usuario->activo) {
            return response()->json(['message' => 'Usuario deshabilitado. Contacte al administrador.'], 403);
        }

        if ($request->filled('rol') && $usuario->rol !== $request->rol) {
            return response()->json(['message' => 'El rol seleccionado no coincide con el usuario.'], 422);
        }

        $token = $usuario->createToken('dtodo-token')->plainTextToken;

        AuditLogger::log($usuario->id_usuario, 'Inicio de sesión', 'Login exitoso desde '.$request->ip());

        return response()->json([
            'token' => $token,
            'usuario' => $usuario,
        ]);
    }

    public function logout(Request $request)
    {
        $usuario = $request->user();

        if ($usuario) {
            $usuario->currentAccessToken()?->delete();
            AuditLogger::log($usuario->id_usuario, 'Cierre de sesión', 'Cierre de sesión desde '.$request->ip());
        }

        return response()->json(['message' => 'Sesión cerrada correctamente.']);
    }

    public function me(Request $request)
    {
        return response()->json($request->user());
    }

    public function actualizarPerfil(Request $request)
    {
        $usuario = $request->user();

        $input = $request->all();
        if (array_key_exists('dni', $input)) {
            $dniTrim = trim((string) ($input['dni'] ?? ''));
            $input['dni'] = $dniTrim === '' ? null : $dniTrim;
        }

        $dniRules = $usuario->rol === 'cliente'
            ? ['sometimes', 'required', 'string', 'regex:/^\d{8,11}$/', Rule::unique('usuarios', 'dni')->ignore($usuario->id_usuario, 'id_usuario')]
            : ['nullable', 'string', 'regex:/^\d{8,11}$/', Rule::unique('usuarios', 'dni')->ignore($usuario->id_usuario, 'id_usuario')];

        $validator = Validator::make($input, [
            'nombre' => 'required|string|min:2|max:150',
            'email' => ['sometimes', 'required', 'email', 'max:150', Rule::unique('usuarios', 'email')->ignore($usuario->id_usuario, 'id_usuario')],
            'dni' => $dniRules,
        ], [
            'dni.regex' => 'El DNI debe contener entre 8 y 11 dígitos numéricos.',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $datos = $validator->validated();
        $usuario->update($datos);

        AuditLogger::log($usuario->id_usuario, 'Actualización de perfil', 'Actualizó sus datos personales.');

        return response()->json($usuario->fresh());
    }

    public function cambiarPassword(Request $request)
    {
        $usuario = $request->user();

        if ($usuario->rol === 'cliente') {
            return response()->json([
                'message' => 'Las cuentas de cliente no utilizan contraseña.',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'password_actual' => 'required|string',
            'password' => ['required', 'string', 'min:8', 'confirmed', 'regex:/^(?=.*[A-Za-z])(?=.*\d).+$/'],
        ], [
            'password.regex' => 'La nueva contraseña debe incluir al menos una letra y un número.',
            'password.confirmed' => 'La confirmación de la nueva contraseña no coincide.',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        if (!Hash::check($request->password_actual, $usuario->password)) {
            return response()->json([
                'message' => 'La contraseña actual no es correcta.',
                'errors' => ['password_actual' => ['La contraseña actual no es correcta.']],
            ], 422);
        }

        $usuario->update([
            'password' => Hash::make($request->password),
        ]);

        $tokenActualId = $usuario->currentAccessToken()?->id;
        if ($tokenActualId) {
            $usuario->tokens()->where('id', '!=', $tokenActualId)->delete();
        }

        AuditLogger::log($usuario->id_usuario, 'Cambio de contraseña', 'Contraseña actualizada desde '.$request->ip());

        return response()->json(['message' => 'Contraseña actualizada correctamente.']);
    }

    public function loginCliente(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'dni' => ['required', 'string', 'regex:/^\d{8,11}$/'],
        ], [
            'dni.regex' => 'El DNI debe tener entre 8 y 11 dígitos numéricos.',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = Usuario::where('dni', $request->dni)->where('rol', 'cliente')->first();

        if (!$user) {
            return response()->json(['message' => 'Cliente no encontrado.'], 404);
        }

        if (!$user->activo) {
            return response()->json(['message' => 'Usuario deshabilitado. Contacte al administrador.'], 403);
        }

        $token = $user->createToken('cliente-token')->plainTextToken;

        AuditLogger::log($user->id_usuario, 'Inicio de sesión cliente', 'Login cliente desde '.$request->ip());

        return response()->json([
            'token' => $token,
            'usuario' => $user,
        ]);
    }

    public function registroCliente(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'dni' => ['required', 'string', 'regex:/^\d{8,11}$/', 'unique:usuarios,dni'],
            'nombre' => 'required|string|min:2|max:150',
        ], [
            'dni.regex' => 'El DNI debe tener entre 8 y 11 dígitos numéricos.',
            'dni.unique' => 'Ya existe una cuenta registrada con este DNI.',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $email = $request->dni.'@cliente.dtodo.com';
        if (Usuario::where('email', $email)->exists()) {
            $email = $request->dni.'.'.Str::lower(Str::random(4)).'@cliente.dtodo.com';
        }

        $user = Usuario::create([
            'nombre' => trim($request->nombre),
            'email' => $email,
            'password' => Hash::make(Str::random(32)),
            'rol' => 'cliente',
            'dni' => $request->dni,
            'activo' => true,
        ]);

        $token = $user->createToken('cliente-token')->plainTextToken;

        AuditLogger::log($user->id_usuario, 'Registro de cliente', 'Nuevo cliente registrado con DNI '.$request->dni);

        return response()->json([
            'token' => $token,
            'usuario' => $user,
        ], 201);
    }
}
