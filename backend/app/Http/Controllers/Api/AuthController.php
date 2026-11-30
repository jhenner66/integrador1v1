<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Usuario;
use App\Services\AuditLogger;
use App\Support\SecurityInspector;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    private const MAX_INTENTOS_FALLIDOS = 3;
    private const SEGUNDOS_BLOQUEO_CUENTA = 60;
    private const MINUTOS_SESION_ACTIVA = 15;
    private const MINUTOS_GRACIA_RESPUESTA = 5;

    public function generarCaptcha()
    {
        $alfabeto = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $codigo = '';
        for ($i = 0; $i < 5; $i++) {
            $codigo .= $alfabeto[random_int(0, strlen($alfabeto) - 1)];
        }

        $token = self::firmarTokenCaptcha($codigo, now()->addMinutes(5)->timestamp, Str::random(16));
        $svg = $this->construirSvgCaptcha($codigo);

        return response()->json([
            'captcha_svg' => 'data:image/svg+xml;charset=utf-8,'.rawurlencode($svg),
            'captcha_token' => $token,
        ]);
    }

    public function registrarEventoSeguridadCliente(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'tipo' => 'required|in:XSS,SQLI',
            'campo' => 'nullable|string|max:60',
            'email' => 'nullable|string|max:150',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $tipo = $request->input('tipo');
        $campo = $request->input('campo', 'formulario');
        $emailRef = $request->filled('email') ? trim((string) $request->input('email')) : null;

        if ($tipo === 'XSS') {
            AuditLogger::security(
                'Intento de ataque XSS bloqueado',
                "Código malicioso neutralizado como texto seguro en campo '{$campo}' desde ".$request->ip(),
                'WARN',
                null,
                $emailRef,
                'proteccion-xss'
            );
        } else {
            AuditLogger::security(
                'Intento de Inyección SQL rechazado',
                "Cadena SQL tratada como texto plano sin ejecución en campo '{$campo}' desde ".$request->ip(),
                'ERROR',
                null,
                $emailRef,
                'proteccion-sqli'
            );
        }

        return response()->json(['registrado' => true]);
    }

    public function login(Request $request)
    {
        $rawEmail = (string) $request->input('email', '');
        $rawPassword = (string) $request->input('password', '');
        $sqliDetectado = SecurityInspector::detectarSqlInjection($rawEmail) || SecurityInspector::detectarSqlInjection($rawPassword);
        $xssDetectado = SecurityInspector::detectarXss($rawEmail) || SecurityInspector::detectarXss($rawPassword);

        // 1. Validar código de verificación visual (si fue enviado por el portal) antes de tocar BD
        if ($request->has('captcha_token') || $request->has('captcha_codigo')) {
            if (!$this->validarCaptcha($request->input('captcha_token'), $request->input('captcha_codigo'))) {
                AuditLogger::security(
                    'Validación Captcha fallida',
                    'Código de verificación visual inválido o reutilizado desde '.$request->ip(),
                    'WARN',
                    null,
                    $rawEmail !== '' ? strtolower(trim($rawEmail)) : null,
                    'autenticacion'
                );

                return response()->json([
                    'code' => 'CAPTCHA_INVALIDO',
                    'title' => 'Código incorrecto',
                    'message' => 'El código de verificación no coincide. Por favor recargue e intente nuevamente.',
                ], 422);
            }
        }

        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required|string',
            'rol' => 'nullable|in:administrador,vendedor,almacen',
        ]);

        if ($validator->fails()) {
            if ($sqliDetectado) {
                AuditLogger::security(
                    'Intento de Inyección SQL rechazado',
                    'Payload SQLi rechazado en validación de inicio de sesión desde '.$request->ip(),
                    'ERROR',
                    null,
                    mb_substr(trim($rawEmail), 0, 150),
                    'proteccion-sqli'
                );
            }
            if ($xssDetectado) {
                AuditLogger::security(
                    'Intento de ataque XSS bloqueado',
                    'Payload XSS rechazado y tratado como texto seguro en login desde '.$request->ip(),
                    'WARN',
                    null,
                    mb_substr(trim($rawEmail), 0, 150),
                    'proteccion-xss'
                );
            }

            return response()->json([
                'errors' => $validator->errors(),
                'sqli_rechazado' => $sqliDetectado,
                'xss_neutralizado' => $xssDetectado,
                'xss_mensaje' => $xssDetectado ? 'El contenido se muestra como texto seguro, sin ejecutar código malicioso.' : null,
            ], 422);
        }

        $emailNormalizado = strtolower(trim($rawEmail));
        $emailKey = md5($emailNormalizado);
        $usuario = Usuario::where('email', $emailNormalizado)->first();

        // 2. Verificar si existe bloqueo temporal activo (60s) en BD o en Caché
        $bloqueoCacheHasta = (int) Cache::get("auth_lockout_{$emailKey}", 0);
        $bloqueoBdHasta = ($usuario && $usuario->bloqueado_hasta) ? $usuario->bloqueado_hasta->timestamp : 0;
        $bloqueoHasta = max($bloqueoCacheHasta, $bloqueoBdHasta);

        if ($bloqueoHasta > now()->timestamp) {
            $restantes = max(1, $bloqueoHasta - now()->timestamp);

            AuditLogger::security(
                'Acceso rechazado por bloqueo activo',
                "Intento de acceso durante ventana de bloqueo ({$restantes}s restantes) desde ".$request->ip(),
                'WARN',
                $usuario?->id_usuario,
                $emailNormalizado,
                'autenticacion'
            );

            return response()->json([
                'code' => 'CUENTA_BLOQUEADA',
                'title' => 'Cuenta bloqueada temporalmente por seguridad',
                'bloqueado' => true,
                'intentos_fallidos' => self::MAX_INTENTOS_FALLIDOS,
                'segundos_restantes' => $restantes,
                'message' => "Ha alcanzado el límite de 3 intentos fallidos. Por motivos de seguridad, la cuenta ha sido bloqueada durante {$restantes} segundos.",
            ], 429);
        }

        // Si el bloqueo en BD ya expiró, limpiar columnas antes de evaluar nuevo intento
        if ($usuario && $usuario->bloqueado_hasta && $usuario->bloqueado_hasta->isPast()) {
            $this->actualizarEstadoSeguridadUsuario($usuario, 0, null);
        }

        if ($usuario && $usuario->rol === 'cliente') {
            return response()->json([
                'message' => 'Esta cuenta es de cliente. Ingresa desde el acceso para clientes.',
            ], 403);
        }

        $credencialesValidas = $usuario && Hash::check($rawPassword, $usuario->password);
        $rolCoincide = !$request->filled('rol') || ($usuario && $usuario->rol === $request->rol);

        if (!$credencialesValidas || !$rolCoincide) {
            if ($sqliDetectado) {
                AuditLogger::security(
                    'Intento de Inyección SQL rechazado',
                    'Cadena SQL en contraseña tratada como texto plano sin ejecutar consultas no autorizadas desde '.$request->ip(),
                    'ERROR',
                    $usuario?->id_usuario,
                    $emailNormalizado,
                    'proteccion-sqli'
                );
            }

            if ($xssDetectado) {
                AuditLogger::security(
                    'Intento de ataque XSS bloqueado',
                    'Etiqueta de script en login neutralizada como texto seguro desde '.$request->ip(),
                    'WARN',
                    $usuario?->id_usuario,
                    $emailNormalizado,
                    'proteccion-xss'
                );
            }

            $aplicarControlIntentos = ($usuario !== null) || $request->filled('rol') || $request->has('captcha_token');

            if ($aplicarControlIntentos) {
                $intentosPrevios = max(
                    (int) Cache::get("auth_attempts_{$emailKey}", 0),
                    (int) ($usuario?->intentos_fallidos ?? 0)
                );
                $intentos = $intentosPrevios + 1;

                if ($intentos >= self::MAX_INTENTOS_FALLIDOS) {
                    $fechaDesbloqueo = now()->addSeconds(self::SEGUNDOS_BLOQUEO_CUENTA);
                    Cache::put("auth_lockout_{$emailKey}", $fechaDesbloqueo->timestamp, self::SEGUNDOS_BLOQUEO_CUENTA);
                    Cache::forget("auth_attempts_{$emailKey}");

                    if ($usuario) {
                        $this->actualizarEstadoSeguridadUsuario($usuario, self::MAX_INTENTOS_FALLIDOS, $fechaDesbloqueo);
                    }

                    AuditLogger::log(
                        $usuario?->id_usuario,
                        'Bloqueo temporal de cuenta',
                        'Cuenta bloqueada por '.self::SEGUNDOS_BLOQUEO_CUENTA.'s tras 3 intentos fallidos desde '.$request->ip(),
                        'ERROR',
                        $request->ip(),
                        $emailNormalizado,
                        'autenticacion'
                    );

                    return response()->json([
                        'code' => 'CUENTA_BLOQUEADA',
                        'title' => 'Cuenta bloqueada temporalmente por seguridad',
                        'bloqueado' => true,
                        'intentos_fallidos' => self::MAX_INTENTOS_FALLIDOS,
                        'segundos_restantes' => self::SEGUNDOS_BLOQUEO_CUENTA,
                        'sqli_rechazado' => $sqliDetectado,
                        'xss_neutralizado' => $xssDetectado,
                        'xss_mensaje' => $xssDetectado ? 'El contenido se muestra como texto seguro, sin ejecutar código malicioso.' : null,
                        'message' => 'Ha alcanzado el límite de 3 intentos fallidos. Por motivos de seguridad, la cuenta ha sido bloqueada durante 60 segundos.',
                    ], 429);
                }

                Cache::put("auth_attempts_{$emailKey}", $intentos, now()->addMinutes(10));
                if ($usuario) {
                    $this->actualizarEstadoSeguridadUsuario($usuario, $intentos, null);
                }

                AuditLogger::log(
                    $usuario?->id_usuario,
                    'Intento fallido de acceso',
                    "Intento fallido ({$intentos}/".self::MAX_INTENTOS_FALLIDOS.') desde '.$request->ip(),
                    'WARN',
                    $request->ip(),
                    $emailNormalizado,
                    'autenticacion'
                );

                $mensaje = !$credencialesValidas
                    ? 'Acceso denegado: Credenciales incorrectas. Verifique su correo y contraseña.'
                    : 'Acceso denegado: El rol seleccionado no corresponde al correo ingresado.';

                return response()->json([
                    'code' => 'CREDENCIALES_INVALIDAS',
                    'title' => 'Acceso denegado',
                    'submensaje' => 'Se ha rechazado el acceso.',
                    'sqli_rechazado' => $sqliDetectado,
                    'xss_neutralizado' => $xssDetectado,
                    'xss_mensaje' => $xssDetectado ? 'El contenido se muestra como texto seguro, sin ejecutar código malicioso.' : null,
                    'intentos_fallidos' => $intentos,
                    'intentos_restantes' => self::MAX_INTENTOS_FALLIDOS - $intentos,
                    'message' => $mensaje,
                ], 401);
            }

            AuditLogger::security(
                'Intento fallido de acceso',
                'Credenciales incorrectas rechazadas desde '.$request->ip(),
                'WARN',
                null,
                $emailNormalizado,
                'autenticacion'
            );

            return response()->json([
                'message' => 'Credenciales incorrectas.',
                'submensaje' => 'Se ha rechazado el acceso.',
                'sqli_rechazado' => $sqliDetectado,
                'xss_neutralizado' => $xssDetectado,
                'xss_mensaje' => $xssDetectado ? 'El contenido se muestra como texto seguro, sin ejecutar código malicioso.' : null,
            ], 401);
        }

        if (!$usuario->activo) {
            AuditLogger::security(
                'Intento de acceso en cuenta inactiva',
                'Intento de login con usuario deshabilitado desde '.$request->ip(),
                'WARN',
                $usuario->id_usuario,
                $emailNormalizado,
                'autenticacion'
            );

            return response()->json(['message' => 'Usuario deshabilitado. Contacte al administrador.'], 403);
        }

        Cache::forget("auth_attempts_{$emailKey}");
        Cache::forget("auth_lockout_{$emailKey}");
        $this->actualizarEstadoSeguridadUsuario($usuario, 0, null);

        $expiraAt = now()->addMinutes(self::MINUTOS_SESION_ACTIVA + self::MINUTOS_GRACIA_RESPUESTA);
        $token = $usuario->createToken('dtodo-token', ['*'], $expiraAt)->plainTextToken;

        AuditLogger::log(
            $usuario->id_usuario,
            'Inicio de sesión',
            'Login exitoso ('.$usuario->rol.') desde '.$request->ip(),
            'INFO',
            $request->ip(),
            $usuario->email,
            'autenticacion'
        );

        return response()->json([
            'token' => $token,
            'usuario' => $usuario->fresh(),
            'sesion' => $this->construirMetadatosSesion($expiraAt),
        ]);
    }

    public function desbloquearRestablecerCuenta(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|max:150',
            'codigo_seguridad' => 'required|string|max:50',
            'password' => ['required', 'string', 'min:8', 'confirmed', 'regex:/^(?=.*[A-Za-z])(?=.*\d).+$/'],
        ], [
            'password.min' => 'La nueva contraseña debe tener al menos 8 caracteres.',
            'password.regex' => 'La nueva contraseña debe incluir al menos una letra y un número.',
            'password.confirmed' => 'La confirmación de la nueva contraseña no coincide.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $emailNormalizado = strtolower(trim((string) $request->email));
        $codigoEsperado = (string) config('services.seguridad.codigo_recuperacion', 'DTODO-2026');

        if (!hash_equals($codigoEsperado, trim((string) $request->codigo_seguridad))) {
            AuditLogger::security(
                'Intento fallido de desbloqueo',
                'Código corporativo de seguridad inválido desde '.$request->ip(),
                'ERROR',
                null,
                $emailNormalizado,
                'autenticacion'
            );

            return response()->json([
                'code' => 'CODIGO_SEGURIDAD_INVALIDO',
                'message' => 'El código de seguridad de tienda es incorrecto.',
            ], 403);
        }

        $usuario = Usuario::where('email', $emailNormalizado)->first();

        if (!$usuario || $usuario->rol === 'cliente') {
            return response()->json([
                'message' => 'No se encontró una cuenta de personal registrada con ese correo electrónico.',
            ], 404);
        }

        if (!$usuario->activo) {
            return response()->json([
                'message' => 'Esta cuenta se encuentra deshabilitada administrativamente.',
            ], 403);
        }

        $datosUpdate = [
            'password' => Hash::make($request->password),
        ];
        if (Schema::hasColumn('usuarios', 'intentos_fallidos')) {
            $datosUpdate['intentos_fallidos'] = 0;
        }
        if (Schema::hasColumn('usuarios', 'bloqueado_hasta')) {
            $datosUpdate['bloqueado_hasta'] = null;
        }

        $usuario->update($datosUpdate);
        $usuario->tokens()->delete();

        $emailKey = md5($emailNormalizado);
        Cache::forget("auth_attempts_{$emailKey}");
        Cache::forget("auth_lockout_{$emailKey}");

        AuditLogger::log(
            $usuario->id_usuario,
            'Restablecimiento y desbloqueo',
            'Contraseña restablecida y bloqueos temporales anulados desde '.$request->ip(),
            'WARN',
            $request->ip(),
            $usuario->email,
            'autenticacion'
        );

        return response()->json([
            'message' => 'Contraseña restablecida y bloqueos temporales anulados correctamente. Ya puede iniciar sesión.',
        ]);
    }

    public function logout(Request $request)
    {
        $usuario = $request->user();

        if ($usuario) {
            $usuario->currentAccessToken()?->delete();
            AuditLogger::log(
                $usuario->id_usuario,
                'Cierre de sesión',
                'Cierre de sesión desde '.$request->ip(),
                'INFO',
                $request->ip(),
                $usuario->email,
                'autenticacion'
            );
        }

        return response()->json(['message' => 'Sesión cerrada correctamente.']);
    }

    public function renovarSesion(Request $request)
    {
        $usuario = $request->user();

        if (!$usuario || !$usuario->activo) {
            return response()->json(['message' => 'Sesión no válida o usuario inactivo.'], 403);
        }

        $usuario->currentAccessToken()?->delete();

        $expiraAt = now()->addMinutes(self::MINUTOS_SESION_ACTIVA + self::MINUTOS_GRACIA_RESPUESTA);
        $nombreToken = $usuario->rol === 'cliente' ? 'cliente-token' : 'dtodo-token';
        $nuevoToken = $usuario->createToken($nombreToken, ['*'], $expiraAt)->plainTextToken;

        AuditLogger::log(
            $usuario->id_usuario,
            'Renovación de sesión',
            'Usuario confirmó continuar su sesión activa por 15 minutos adicionales desde '.$request->ip(),
            'INFO',
            $request->ip(),
            $usuario->email,
            'autenticacion'
        );

        return response()->json([
            'message' => 'Sesión renovada por 15 minutos adicionales.',
            'token' => $nuevoToken,
            'usuario' => $usuario->fresh(),
            'sesion' => $this->construirMetadatosSesion($expiraAt),
        ]);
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

        AuditLogger::log(
            $usuario->id_usuario,
            'Cambio de contraseña',
            'Contraseña actualizada desde '.$request->ip(),
            'INFO',
            $request->ip(),
            $usuario->email,
            'autenticacion'
        );

        return response()->json(['message' => 'Contraseña actualizada correctamente.']);
    }

    public function loginCliente(Request $request)
    {
        $rawDni = (string) $request->input('dni', '');
        $sqliDetectado = SecurityInspector::detectarSqlInjection($rawDni);
        $xssDetectado = SecurityInspector::detectarXss($rawDni);

        if ($sqliDetectado) {
            AuditLogger::security('Intento de Inyección SQL rechazado', 'Payload SQLi en acceso cliente desde '.$request->ip(), 'ERROR', null, null, 'proteccion-sqli');
        }
        if ($xssDetectado) {
            AuditLogger::security('Intento de ataque XSS bloqueado', 'Payload XSS en acceso cliente desde '.$request->ip(), 'WARN', null, null, 'proteccion-xss');
        }

        $validator = Validator::make($request->all(), [
            'dni' => ['required', 'string', 'regex:/^\d{8,11}$/'],
        ], [
            'dni.regex' => 'El DNI debe tener entre 8 y 11 dígitos numéricos.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors(),
                'sqli_rechazado' => $sqliDetectado,
                'xss_neutralizado' => $xssDetectado,
            ], 422);
        }

        $user = Usuario::where('dni', $request->dni)->where('rol', 'cliente')->first();

        if (!$user) {
            return response()->json(['message' => 'Cliente no encontrado.'], 404);
        }

        if (!$user->activo) {
            return response()->json(['message' => 'Usuario deshabilitado. Contacte al administrador.'], 403);
        }

        $expiraAt = now()->addMinutes(self::MINUTOS_SESION_ACTIVA + self::MINUTOS_GRACIA_RESPUESTA);
        $token = $user->createToken('cliente-token', ['*'], $expiraAt)->plainTextToken;

        AuditLogger::log($user->id_usuario, 'Inicio de sesión cliente', 'Login cliente desde '.$request->ip(), 'INFO', $request->ip(), $user->email, 'autenticacion');

        return response()->json([
            'token' => $token,
            'usuario' => $user,
            'sesion' => $this->construirMetadatosSesion($expiraAt),
        ]);
    }

    public function registroCliente(Request $request)
    {
        $rawNombre = (string) $request->input('nombre', '');
        $rawDni = (string) $request->input('dni', '');
        $xssDetectado = SecurityInspector::detectarXss($rawNombre) || SecurityInspector::detectarXss($rawDni);
        $sqliDetectado = SecurityInspector::detectarSqlInjection($rawNombre) || SecurityInspector::detectarSqlInjection($rawDni);

        if ($xssDetectado) {
            AuditLogger::security('Intento de ataque XSS neutralizado', 'Nombre en registro cliente tratado como texto seguro desde '.$request->ip(), 'WARN', null, null, 'proteccion-xss');
        }
        if ($sqliDetectado) {
            AuditLogger::security('Patrón SQLi neutralizado', 'Entrada en registro cliente tratada como parámetro seguro desde '.$request->ip(), 'ERROR', null, null, 'proteccion-sqli');
        }

        $validator = Validator::make($request->all(), [
            'dni' => ['required', 'string', 'regex:/^\d{8,11}$/', 'unique:usuarios,dni'],
            'nombre' => 'required|string|min:2|max:150',
        ], [
            'dni.regex' => 'El DNI debe tener entre 8 y 11 dígitos numéricos.',
            'dni.unique' => 'Ya existe una cuenta registrada con este DNI.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors(),
                'xss_neutralizado' => $xssDetectado,
                'sqli_rechazado' => $sqliDetectado,
            ], 422);
        }

        $email = $request->dni.'@cliente.dtodo.com';
        if (Usuario::where('email', $email)->exists()) {
            $email = $request->dni.'.'.Str::lower(Str::random(4)).'@cliente.dtodo.com';
        }

        $user = Usuario::create([
            'nombre' => trim($rawNombre),
            'email' => $email,
            'password' => Hash::make(Str::random(32)),
            'rol' => 'cliente',
            'dni' => $request->dni,
            'activo' => true,
        ]);

        $expiraAt = now()->addMinutes(self::MINUTOS_SESION_ACTIVA + self::MINUTOS_GRACIA_RESPUESTA);
        $token = $user->createToken('cliente-token', ['*'], $expiraAt)->plainTextToken;

        AuditLogger::log($user->id_usuario, 'Registro de cliente', 'Nuevo cliente registrado con DNI '.$request->dni, 'INFO', $request->ip(), $email, 'autenticacion');

        return response()->json([
            'token' => $token,
            'usuario' => $user,
            'sesion' => $this->construirMetadatosSesion($expiraAt),
            'xss_neutralizado' => $xssDetectado,
            'xss_mensaje' => $xssDetectado ? 'El contenido se muestra como texto seguro, sin ejecutar código malicioso.' : null,
        ], 201);
    }

    private function construirMetadatosSesion(\Carbon\CarbonInterface $expiraAt): array
    {
        return [
            'duracion_minutos' => self::MINUTOS_SESION_ACTIVA,
            'gracia_minutos' => self::MINUTOS_GRACIA_RESPUESTA,
            'aviso_en_segundos' => self::MINUTOS_SESION_ACTIVA * 60,
            'cierre_en_segundos' => (self::MINUTOS_SESION_ACTIVA + self::MINUTOS_GRACIA_RESPUESTA) * 60,
            'expira_at' => $expiraAt->toIso8601String(),
        ];
    }

    public static function firmarTokenCaptcha(string $codigo, int $exp, string $nonce): string
    {
        $secreto = self::obtenerSecretoCaptcha();
        $keystream = hash_hmac('sha256', "{$nonce}|{$exp}", $secreto, true);
        $cifrado = $codigo ^ substr($keystream, 0, strlen($codigo));

        $body = rtrim(strtr(base64_encode((string) json_encode([
            'c' => base64_encode($cifrado),
            'e' => $exp,
            'n' => $nonce,
        ])), '+/', '-_'), '=');

        $firma = hash_hmac('sha256', $body, $secreto);

        return "{$body}.{$firma}";
    }

    public static function decodificarTokenCaptcha(string $token): ?array
    {
        $partes = explode('.', $token, 2);
        if (count($partes) !== 2) {
            return null;
        }

        [$body, $firma] = $partes;
        $secreto = self::obtenerSecretoCaptcha();
        $firmaEsperada = hash_hmac('sha256', $body, $secreto);

        if (!hash_equals($firmaEsperada, $firma)) {
            return null;
        }

        $json = base64_decode(strtr($body, '-_', '+/'), true);
        if ($json === false) {
            return null;
        }

        $payload = json_decode($json, true);
        if (!is_array($payload) || empty($payload['c']) || empty($payload['e']) || empty($payload['n'])) {
            return null;
        }

        $cifrado = base64_decode((string) $payload['c'], true);
        if ($cifrado === false || $cifrado === '') {
            return null;
        }

        $exp = (int) $payload['e'];
        $nonce = (string) $payload['n'];
        $keystream = hash_hmac('sha256', "{$nonce}|{$exp}", $secreto, true);
        $codigo = $cifrado ^ substr($keystream, 0, strlen($cifrado));

        return [
            'code' => $codigo,
            'exp' => $exp,
            'nonce' => $nonce,
        ];
    }

    private function actualizarEstadoSeguridadUsuario(Usuario $usuario, int $intentos, mixed $bloqueadoHasta): void
    {
        try {
            $cambios = [];
            if (Schema::hasColumn('usuarios', 'intentos_fallidos')) {
                $cambios['intentos_fallidos'] = $intentos;
            }
            if (Schema::hasColumn('usuarios', 'bloqueado_hasta')) {
                $cambios['bloqueado_hasta'] = $bloqueadoHasta;
            }
            if ($cambios !== []) {
                $usuario->update($cambios);
            }
        } catch (\Throwable) {
            // Respaldo silencioso si la tabla está en migración
        }
    }

    private static function obtenerSecretoCaptcha(): string
    {
        $appKey = (string) config('app.key', '');
        if ($appKey !== '') {
            return hash('sha256', $appKey.'|dtodo-captcha');
        }

        return hash(
            'sha256',
            'dtodo-captcha-fallback|'
            .config('database.connections.mysql.host', '')
            .'|'
            .config('database.connections.mysql.username', '')
            .'|'
            .config('database.connections.mysql.password', 'dtodo-2026')
        );
    }

    private function validarCaptcha(?string $token, ?string $codigoIngresado): bool
    {
        if (!filled($token) || !filled($codigoIngresado)) {
            return false;
        }

        try {
            $payload = self::decodificarTokenCaptcha((string) $token);
            if (!$payload || (int) $payload['exp'] < now()->timestamp) {
                return false;
            }

            $nonceKey = 'captcha_nonce_'.md5((string) $payload['nonce']);
            if (!Cache::add($nonceKey, 1, now()->addMinutes(6))) {
                return false;
            }

            $normalizado = strtoupper(preg_replace('/\s+/', '', (string) $codigoIngresado));

            return hash_equals((string) $payload['code'], $normalizado);
        } catch (\Throwable) {
            return false;
        }
    }

    private function construirSvgCaptcha(string $codigo): string
    {
        $charsSvg = '';
        $letras = str_split($codigo);
        foreach ($letras as $i => $ch) {
            $x = 24 + ($i * 28);
            $y = 30 + (($i % 2 === 0) ? -2 : 3);
            $rot = ($i % 2 === 0) ? -6 : 6;
            $charsSvg .= sprintf(
                '<text x="%d" y="%d" fill="#ffffff" font-family="Courier New, monospace" font-size="21" font-weight="bold" transform="rotate(%d %d %d)">%s</text>',
                $x,
                $y,
                $rot,
                $x,
                $y,
                htmlspecialchars($ch, ENT_QUOTES, 'UTF-8')
            );
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" width="168" height="44" viewBox="0 0 168 44">'
            .'<rect width="168" height="44" rx="8" fill="#1b4d35"/>'
            .'<path d="M8 12 Q 55 34 160 14" stroke="#3a7a59" stroke-width="1.4" fill="none" opacity="0.65"/>'
            .'<path d="M12 34 Q 88 8 156 32" stroke="#68a885" stroke-width="1.1" fill="none" opacity="0.5"/>'
            .$charsSvg
            .'</svg>';
    }
}
