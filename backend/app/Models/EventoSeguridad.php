<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EventoSeguridad extends Model
{
    public $timestamps = false;

    protected $table = 'eventos_seguridad';
    protected $primaryKey = 'id_evento';

    protected $fillable = [
        'id_usuario',
        'email_referencia',
        'nivel',
        'tipo_evento',
        'modulo',
        'detalle',
        'ip_origen',
        'user_agent',
        'fecha',
    ];

    protected $casts = [
        'fecha' => 'datetime',
    ];

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }
}
