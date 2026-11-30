<?php

namespace App\Support;

class SecurityInspector
{
    /**
     * Detecta firmas comunes de inyección SQL en entradas de usuario.
     */
    public static function detectarSqlInjection(?string $valor): bool
    {
        if ($valor === null || $valor === '') {
            return false;
        }

        $patrones = [
            "/(?:^|['\"\s)])\s*(?:OR|AND)\s+['\"]?[0-9a-zA-Z_]+['\"]?\s*=\s*['\"]?[0-9a-zA-Z_]+/i",
            "/['\"]\s*(?:--|#|\/\*)/",
            "/\bUNION\s+(?:ALL\s+)?SELECT\b/i",
            "/;\s*(?:DROP|DELETE|UPDATE|INSERT|ALTER|TRUNCATE)\s+/i",
            "/\b(?:SLEEP|BENCHMARK|WAITFOR\s+DELAY)\s*\(/i",
        ];

        foreach ($patrones as $patron) {
            if (preg_match($patron, $valor) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * Detecta vectores de Cross-Site Scripting (XSS) como <script>, manejadores on* o javascript:.
     */
    public static function detectarXss(?string $valor): bool
    {
        if ($valor === null || $valor === '') {
            return false;
        }

        $patrones = [
            '/<\s*\/?\s*(?:script|iframe|object|embed|svg|math|meta|link|style)\b/i',
            '/\bon(?:error|load|click|mouseover|focus|blur|submit|input|change|keyup|keydown)\s*=/i',
            '/(?:javascript|vbscript|data\s*:\s*text\/html)\s*:/i',
        ];

        foreach ($patrones as $patron) {
            if (preg_match($patron, $valor) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * Limpia bytes nulos y caracteres de control peligrosos manteniendo el contenido como texto literal inerte.
     */
    public static function limpiarCaracteresControl(string $valor): string
    {
        return preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $valor) ?? $valor;
    }
}
