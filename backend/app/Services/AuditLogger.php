<?php

namespace App\Services;

use App\Models\HistorialUsuario;

class AuditLogger
{
    public static function log(?int $userId, string $accion, string $detalle): void
    {
        if (!$userId) {
            return;
        }

        HistorialUsuario::create([
            'id_usuario' => $userId,
            'accion' => mb_substr($accion, 0, 100),
            'detalle' => mb_substr($detalle, 0, 255),
            'fecha' => now(),
        ]);
    }
}
