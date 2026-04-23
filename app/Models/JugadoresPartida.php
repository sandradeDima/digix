<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Enums\Estado;
class JugadoresPartida extends Model
{
    use HasFactory;
    protected $table = "jugadores_partida";
    protected $fillable = [
        'id',
        'cantidad_ficha_jugador',
        'posicion_jugador_en_silla',
        'is_dealer',
        'es_ganador',
        'is_small_blind',
        'is_big_blind',
        'es_turno',
        'monto_apuesta',
        'partida_id',
        'user_id',
        'estado_jugador',
        // 'user_retirado',
        'estado',
        'time_banks_restantes_jugador',
        'listo_siguiente_partida',
        'tiempo_expiracion_turno',
    ];

    protected $hidden = [
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'listo_siguiente_partida' => 'boolean',
    ];
    public function scopeActive($query)
    {
        return $query->where('estado', 'activo');
    }
    public function scopeJugadorSalaEspera($query, $partidaId, $userId)
    {
        return $query->where('estado_jugador', Estado::SALA_ESPERA->value)
            ->where('partida_id', $partidaId)
            ->where('user_id', $userId);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
    public function partida()
    {
        return $this->belongsTo(Partida::class, 'partida_id', 'id');
    }


}
