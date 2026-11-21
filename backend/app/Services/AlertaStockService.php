<?php

namespace App\Services;

use App\Models\Alerta;
use App\Models\Producto;

class AlertaStockService
{
    public function evaluar(Producto $producto): string
    {
        $producto->refresh();

        $activas = Alerta::where('id_producto', $producto->id_producto)
            ->where('tipo', 'stock_bajo')
            ->where('atendida', false)
            ->orderBy('id_alerta')
            ->get();

        if (!$producto->activo) {
            if ($activas->isNotEmpty()) {
                Alerta::where('id_producto', $producto->id_producto)
                    ->where('tipo', 'stock_bajo')
                    ->where('atendida', false)
                    ->update(['atendida' => true]);

                return 'resuelta';
            }

            return 'sin_cambios';
        }

        if ($producto->stock <= $producto->stock_minimo) {
            $mensaje = "Stock bajo: {$producto->nombre} tiene {$producto->stock} unidades (mínimo {$producto->stock_minimo}).";

            if ($activas->isEmpty()) {
                Alerta::create([
                    'id_producto' => $producto->id_producto,
                    'tipo' => 'stock_bajo',
                    'mensaje' => $mensaje,
                    'atendida' => false,
                ]);

                return 'creada';
            }

            $primera = $activas->first();
            if ($primera->mensaje !== $mensaje) {
                $primera->update(['mensaje' => $mensaje]);
            }

            if ($activas->count() > 1) {
                $idsExtra = $activas->slice(1)->pluck('id_alerta');
                Alerta::whereIn('id_alerta', $idsExtra)->update(['atendida' => true]);
            }

            return 'sin_cambios';
        }

        if ($activas->isNotEmpty()) {
            Alerta::where('id_producto', $producto->id_producto)
                ->where('tipo', 'stock_bajo')
                ->where('atendida', false)
                ->update(['atendida' => true]);

            return 'resuelta';
        }

        return 'sin_cambios';
    }

    public function sincronizarTodas(): array
    {
        $creadas = 0;
        $resueltas = 0;

        $inactivasResueltas = Alerta::where('tipo', 'stock_bajo')
            ->where('atendida', false)
            ->whereHas('producto', fn ($q) => $q->where('activo', false))
            ->update(['atendida' => true]);

        $resueltas += $inactivasResueltas;

        Producto::where('activo', true)
            ->orderBy('id_producto')
            ->chunkById(100, function ($productos) use (&$creadas, &$resueltas) {
                foreach ($productos as $producto) {
                    $estado = $this->evaluar($producto);
                    if ($estado === 'creada') {
                        $creadas++;
                    } elseif ($estado === 'resuelta') {
                        $resueltas++;
                    }
                }
            }, 'id_producto');

        return [
            'creadas' => $creadas,
            'resueltas' => $resueltas,
        ];
    }
}
