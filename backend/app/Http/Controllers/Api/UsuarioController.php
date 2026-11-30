<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Usuario;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class UsuarioController extends Controller
{
    public function index(Request $request)
    {
        $query = Usuario::query();

        if ($request->filled('rol')) {
            $query->where('rol', $request->rol);
        }

        if ($request->has('activo') && $request->input('activo') !== '') {
            $query->where('activo', $request->boolean('activo'));
        }

        return response()->json($query->orderBy('nombre')->get());
    }

    public function show(Usuario $usuario)
    {
        $usuario->loadCount(['ventas', 'pedidos'])->load([
            'historial' => fn ($q) => $q->orderByDesc('fecha')->orderByDesc('id_historial')->limit(10),
        ]);

        return response()->json($usuario);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nombre' => 'required|string|max:150',
            'email' => 'required|email|unique:usuarios,email',
            'password' => 'required|string|min:8',
            'rol' => 'required|in:administrador,vendedor,almacen',
            'dni' => ['nullable', 'string', 'regex:/^\d{8,11}$/', 'unique:usuarios,dni'],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $usuario = Usuario::create([
            'nombre' => $request->nombre,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'rol' => $request->rol,
            'dni' => $request->filled('dni') ? trim((string) $request->dni) : null,
            'activo' => true,
        ]);

        AuditLogger::log(
            $request->user()->id_usuario,
            'Creación de usuario',
            "Usuario {$usuario->email} ({$usuario->rol})"
        );

        return response()->json($usuario, 201);
    }

    public function update(Request $request, Usuario $usuario)
    {
        $validator = Validator::make($request->all(), [
            'nombre' => 'sometimes|required|string|max:150',
            'email' => ['sometimes', 'required', 'email', Rule::unique('usuarios', 'email')->ignore($usuario->id_usuario, 'id_usuario')],
            'rol' => 'sometimes|in:administrador,vendedor,almacen,cliente',
            'activo' => 'sometimes|boolean',
            'password' => 'nullable|string|min:8',
            'dni' => ['nullable', 'string', 'regex:/^\d{8,11}$/', Rule::unique('usuarios', 'dni')->ignore($usuario->id_usuario, 'id_usuario')],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $datos = $validator->validated();
        $actor = $request->user();

        if ($actor && (int) $actor->id_usuario === (int) $usuario->id_usuario) {
            if (array_key_exists('activo', $datos) && !$datos['activo']) {
                return response()->json(['message' => 'No puedes desactivar tu propia cuenta.'], 422);
            }
            if (array_key_exists('rol', $datos) && $datos['rol'] !== 'administrador') {
                return response()->json(['message' => 'No puedes quitarte el rol de administrador.'], 422);
            }
        }

        $pierdePrivilegioAdmin = $usuario->rol === 'administrador' && $usuario->activo && (
            (array_key_exists('activo', $datos) && !$datos['activo']) ||
            (array_key_exists('rol', $datos) && $datos['rol'] !== 'administrador')
        );

        if ($pierdePrivilegioAdmin) {
            $otrosAdmins = Usuario::where('rol', 'administrador')
                ->where('activo', true)
                ->where('id_usuario', '!=', $usuario->id_usuario)
                ->count();

            if ($otrosAdmins === 0) {
                return response()->json(['message' => 'Debe permanecer al menos un administrador activo en el sistema.'], 422);
            }
        }

        if (!empty($datos['password'])) {
            $datos['password'] = Hash::make($datos['password']);
            $cambioPassword = true;
        } else {
            unset($datos['password']);
            $cambioPassword = false;
        }

        $seDesactiva = array_key_exists('activo', $datos) && !$datos['activo'];
        $seReactiva = array_key_exists('activo', $datos) && (bool) $datos['activo'];

        if (($seReactiva || $cambioPassword) && \Illuminate\Support\Facades\Schema::hasColumn('usuarios', 'intentos_fallidos')) {
            $datos['intentos_fallidos'] = 0;
            $datos['bloqueado_hasta'] = null;
        }

        $usuario->update($datos);

        if ($seDesactiva || $cambioPassword) {
            $usuario->tokens()->delete();
        }

        AuditLogger::log(
            $actor->id_usuario,
            'Edición de usuario',
            "Usuario {$usuario->email} actualizado".($seDesactiva ? ' (desactivado)' : '')
        );

        return response()->json($usuario->fresh());
    }

    public function destroy(Request $request, Usuario $usuario)
    {
        $actor = $request->user();

        if ($actor && (int) $actor->id_usuario === (int) $usuario->id_usuario) {
            return response()->json(['message' => 'No puedes desactivar tu propia cuenta.'], 422);
        }

        if ($usuario->rol === 'administrador' && $usuario->activo) {
            $otrosAdmins = Usuario::where('rol', 'administrador')
                ->where('activo', true)
                ->where('id_usuario', '!=', $usuario->id_usuario)
                ->count();

            if ($otrosAdmins === 0) {
                return response()->json(['message' => 'Debe permanecer al menos un administrador activo en el sistema.'], 422);
            }
        }

        $usuario->update(['activo' => false]);
        $usuario->tokens()->delete();

        AuditLogger::log(
            $actor->id_usuario,
            'Desactivación de usuario',
            "Usuario {$usuario->email} desactivado y sesiones revocadas"
        );

        return response()->json(['message' => 'Usuario desactivado.']);
    }
}
