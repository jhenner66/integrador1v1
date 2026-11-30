<?php

namespace App\Http\Middleware;

use App\Services\AuditLogger;
use App\Support\SecurityInspector;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityInputGuard
{
    private const CAMPOS_EXCLUIDOS = [
        'captcha_token',
        '_token',
    ];

    private const CAMPOS_CLAVE = [
        'password',
        'password_actual',
        'password_confirmation',
        'codigo_seguridad',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $xssCampos = [];
        $sqliCampos = [];

        $entradas = $request->all();
        $limpias = $this->inspeccionarYLimpiaRecursivo($entradas, '', $xssCampos, $sqliCampos);
        $request->merge($limpias);

        $xssDetectado = count($xssCampos) > 0;
        $sqliDetectado = count($sqliCampos) > 0;

        $request->attributes->set('xss_detectado', $xssDetectado);
        $request->attributes->set('sqli_detectado', $sqliDetectado);

        // En rutas distintas al login (donde AuthController registra contexto detallado), dejamos rastro automático
        $esRutaAuth = $request->is('api/login', 'api/login-cliente', 'api/registro-cliente');

        if (!$esRutaAuth && ($xssDetectado || $sqliDetectado)) {
            $user = $request->user();
            if ($xssDetectado) {
                AuditLogger::security(
                    'Intento de ataque XSS neutralizado',
                    'Contenido potencialmente malicioso tratado como texto seguro en campos: '.implode(', ', array_slice($xssCampos, 0, 5)),
                    'WARN',
                    $user?->id_usuario,
                    $user?->email,
                    'proteccion-xss'
                );
            }
            if ($sqliDetectado) {
                AuditLogger::security(
                    'Patrón SQLi neutralizado',
                    'Entrada con patrón SQL procesada como parámetro seguro en campos: '.implode(', ', array_slice($sqliCampos, 0, 5)),
                    'ERROR',
                    $user?->id_usuario,
                    $user?->email,
                    'proteccion-sqli'
                );
            }
        }

        $response = $next($request);

        if ($xssDetectado) {
            $response->headers->set('X-XSS-Neutralized', '1');
            $response->headers->set('X-Security-Notice', 'El contenido se muestra como texto seguro, sin ejecutar codigo malicioso.');
        }

        return $response;
    }

    private function inspeccionarYLimpiaRecursivo(array $datos, string $prefijo, array &$xssCampos, array &$sqliCampos): array
    {
        foreach ($datos as $clave => $valor) {
            $nombreCampo = $prefijo !== '' ? "{$prefijo}.{$clave}" : (string) $clave;

            if (in_array((string) $clave, self::CAMPOS_EXCLUIDOS, true)) {
                continue;
            }

            if (is_array($valor)) {
                $datos[$clave] = $this->inspeccionarYLimpiaRecursivo($valor, $nombreCampo, $xssCampos, $sqliCampos);
                continue;
            }

            if (!is_string($valor)) {
                continue;
            }

            if (SecurityInspector::detectarXss($valor)) {
                $xssCampos[] = $nombreCampo;
            }

            if (SecurityInspector::detectarSqlInjection($valor)) {
                $sqliCampos[] = $nombreCampo;
            }

            if (!in_array((string) $clave, self::CAMPOS_CLAVE, true)) {
                $datos[$clave] = SecurityInspector::limpiarCaracteresControl($valor);
            }
        }

        return $datos;
    }
}
