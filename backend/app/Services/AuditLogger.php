<?php

namespace App\Services;

use App\Models\EventoSeguridad;
use App\Models\HistorialUsuario;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class AuditLogger
{
    public static function log(
        ?int $userId,
        string $accion,
        string $detalle,
        ?string $nivel = null,
        ?string $ip = null,
        ?string $emailReferencia = null,
        string $modulo = 'sistema'
    ): void {
        $nivelFinal = strtoupper($nivel ?: self::inferirNivel($accion));
        $ipOrigen = $ip ?: (app()->runningInConsole() && !app()->runningUnitTests() ? '127.0.0.1' : request()?->ip());
        $userAgent = request()?->userAgent();
        $ahora = now();

        $accionCorta = mb_substr($accion, 0, 100);
        $detalleCorto = mb_substr($detalle, 0, 255);

        // 1. Registro estructurado en consola/logs del servidor (estilo Logback/SIEM para supervisión)
        $timestampLog = $ahora->format('H:i:s,v');
        $lineaConsola = sprintf(
            '%s |-%s in SecurityEventLogger [modulo=%s ip=%s usuario=%s] - %s: %s',
            $timestampLog,
            $nivelFinal,
            $modulo,
            $ipOrigen ?: 'N/A',
            $emailReferencia ?: ($userId ? "#{$userId}" : 'anonimo'),
            $accionCorta,
            $detalleCorto
        );

        match ($nivelFinal) {
            'ERROR' => Log::error($lineaConsola),
            'WARN' => Log::warning($lineaConsola),
            default => Log::info($lineaConsola),
        };

        // 2. Registro en historial_usuario (cuando corresponde a un usuario identificado)
        if ($userId) {
            try {
                $datosHistorial = [
                    'id_usuario' => $userId,
                    'accion' => $accionCorta,
                    'detalle' => $detalleCorto,
                    'fecha' => $ahora,
                ];

                if (Schema::hasColumn('historial_usuario', 'nivel')) {
                    $datosHistorial['nivel'] = $nivelFinal;
                }
                if (Schema::hasColumn('historial_usuario', 'ip_origen')) {
                    $datosHistorial['ip_origen'] = $ipOrigen ? mb_substr($ipOrigen, 0, 45) : null;
                }

                HistorialUsuario::create($datosHistorial);
            } catch (\Throwable) {
                // Evita interrumpir el flujo principal si ocurre un fallo transitorio de auditoría
            }
        }

        // 3. Registro en eventos_seguridad (incluye intentos anónimos, SQLi, XSS, fallos y accesos)
        if (self::esEventoSeguridad($accionCorta, $modulo) && Schema::hasTable('eventos_seguridad')) {
            try {
                EventoSeguridad::create([
                    'id_usuario' => $userId,
                    'email_referencia' => $emailReferencia ? mb_substr($emailReferencia, 0, 150) : null,
                    'nivel' => $nivelFinal,
                    'tipo_evento' => $accionCorta,
                    'modulo' => mb_substr($modulo, 0, 60),
                    'detalle' => $detalleCorto,
                    'ip_origen' => $ipOrigen ? mb_substr($ipOrigen, 0, 45) : null,
                    'user_agent' => $userAgent ? mb_substr($userAgent, 0, 255) : null,
                    'fecha' => $ahora,
                ]);
            } catch (\Throwable) {
                // Respaldo silencioso
            }
        }
    }

    public static function security(
        string $tipoEvento,
        string $detalle,
        string $nivel = 'WARN',
        ?int $userId = null,
        ?string $emailReferencia = null,
        string $modulo = 'seguridad'
    ): void {
        self::log($userId, $tipoEvento, $detalle, $nivel, request()?->ip(), $emailReferencia, $modulo);
    }

    private static function inferirNivel(string $accion): string
    {
        $a = mb_strtolower($accion, 'UTF-8');

        if (
            str_contains($a, 'bloqueo') ||
            str_contains($a, 'sql') ||
            str_contains($a, 'inyecci') ||
            str_contains($a, 'denegado') ||
            str_contains($a, 'desactivaci')
        ) {
            return 'ERROR';
        }

        if (
            str_contains($a, 'fallido') ||
            str_contains($a, 'xss') ||
            str_contains($a, 'captcha') ||
            str_contains($a, 'sospechos') ||
            str_contains($a, 'restablecimiento')
        ) {
            return 'WARN';
        }

        return 'INFO';
    }

    private static function esEventoSeguridad(string $accion, string $modulo): bool
    {
        if (in_array($modulo, ['seguridad', 'autenticacion', 'acceso'], true)) {
            return true;
        }

        $a = mb_strtolower($accion, 'UTF-8');
        $claves = [
            'inicio de sesión',
            'cierre de sesión',
            'intento',
            'bloqueo',
            'restablecimiento',
            'contraseña',
            'usuario',
            'xss',
            'sql',
            'captcha',
            'acceso',
        ];

        foreach ($claves as $clave) {
            if (str_contains($a, $clave)) {
                return true;
            }
        }

        return false;
    }
}
