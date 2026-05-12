<?php

namespace App\Models;

use App\Enums\Estado;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;


class Partida extends Model
{
    use HasFactory;

    protected $table = 'partidas';
    protected $fillable = [
        'id',
        'estado',
        'codigo',
        'modalidad',
        'monto_total_bote',
        'fecha_hora_iniciado',
        'fecha_hora_finalizado',
        'ready_deadline_at',
        'estado_partida',
        'estado_juego',
        'ganador_id',
        'mesa_id'
    ];
    public function scopeActive($query)
    {
        return $query->where('estado', 'activo');
    }

    public function scopeEnespera($query)
    {
        return $query->where('estado_partida', 'en_espera');
    }
    public function scopeEnpausa($query)
    {
        return $query->where('estado_partida', 'en_pausa');
    }
    public function scopeEnCurso($query)
    {
        return $query->where('estado_partida', 'es_curso');
    }
    public function scopeFinalizado($query)
    {
        return $query->where('estado_partida', 'finalizado');
    }
    public function scopeCancelada($query)
    {
        return $query->where('estado_partida', 'cancelada');
    }
    protected $hidden = [
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'ready_deadline_at' => 'datetime',
    ];

    public function scopeActivas($query)
    {
        return $query->whereIn('estado_partida', [
            Estado::ESPERANDO_INICIO->value,
            Estado::ACTIVA->value,
            Estado::PAUSADA->value,
            Estado::ESPERANDO_COUPIER->value,
            Estado::ESPERANDO_GANADOR->value
        ]);
    }
    public function scopeConEstados($query)
    {
        return $query->whereIn('estado_partida', [
            Estado::ESPERANDO_INICIO->value,
            Estado::ACTIVA->value,
            Estado::PAUSADA->value,
            Estado::FINALIZADA->value
        ]);
    }
    public function scopePartidaActual($query)
    {
        return $query->whereIn('estado_partida', [
            Estado::ACTIVA->value,
            Estado::ESPERANDO_COUPIER->value
        ]);
    }

    public function mesa()
    {
        return $this->belongsTo(Mesa::class);
    }
    public function ganador()
    {
        return $this->belongsTo(User::class, 'ganador_id', 'id');
    }

    public function jugadores_partidas()
    {
        return $this->hasMany(JugadoresPartida::class, 'partida_id', 'id');
    }

    public function rondas()
    {
        return $this->hasMany(Ronda::class, 'partida_id', 'id');
    }
    public function pozos()
    {
        return $this->hasMany(Pozo::class, 'partida_id', 'id');
    }
    public function cartas_privadas()
    {
        return $this->hasMany(CartaPrivada::class, 'partida_id', 'id');
    }


}
