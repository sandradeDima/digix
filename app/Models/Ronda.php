<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ronda extends Model
{
    use HasFactory;
    protected $table = "rondas";
    protected $fillable = [
        'id',
        'nro_ronda',
        'nombre',
        'estado_ronda',
        'es_ganador',
        'monto_bote',
        'partida_id',
    ];

    protected $hidden = [
        'created_at',
        'updated_at',
    ];

    /*
    protected $casts = [
        'cartas_comunitarias' => 'array',  // Si ya definiste esto, no necesitarás json_decode manualmente
    ];
*/

    public function scopeActive($query)
    {
        return $query->where('estado', 'activo');
    }
    public function scopeEncurso($query)
    {
        return $query->where('estado_ronda', 'en_curso');
    }
    public function user()
    {
        return $this->belongsTo(User::class);
    }
    public function apuestas_en_rondas()
    {
        return $this->hasMany(ApuestaEnRonda::class);
    }
    public function acciones_permitidas()
    {
        return $this->hasMany(AccionPermitida::class, 'ronda_id', 'id');
    }

    public static function find_apuesta_mayor_ronda($partida_id)
    {
        $model_ra = self::where('partida_id', $partida_id)
            ->withMax('apuestas_en_rondas', 'monto')
            ->orderBy('apuestas_en_rondas_max_monto', 'desc')
            ->first();
        return $model_ra;
    }
    public static function find_apuesta_mayor_en_ronda($partida_id, $ronda_id)
    {
        return self::where('partida_id', $partida_id)
            ->where('id', $ronda_id)
            ->withMax('apuestas_en_rondas', 'monto')
            ->orderBy('apuestas_en_rondas_max_monto', 'desc')
            ->first();
    }
    public static function find_apuesta_user_rondas($partida_id, $userId)
    {
        return self::where('partida_id', $partida_id)
            ->withSum([
                'apuestas_en_rondas as monto_apuestas' => function ($query) use ($userId) {
                    $query->where('user_id', $userId);
                }
            ], 'monto')->get()
            ->map(function ($apuesta) {
                $apuesta->monto_apuestas = $apuesta->monto_apuestas ?? 0;
                return $apuesta;
            })
            ->first();




    }
    public function partida()
    {
        return $this->belongsTo(Partida::class, 'partida_id', 'id');
    }
    public function carta_comunitarias()
    {
        return $this->hasMany(CartaComunitaria::class, 'ronda_id', 'id')->where('estado', 'activo');
    }

    public function pozos()
    {
        return $this->hasMany(Pozo::class, 'ronda _id', 'id');
    }

}
