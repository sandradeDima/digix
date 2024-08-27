<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ApuestaEnRonda extends Model
{
    use HasFactory;
    protected $table="apuestas_en_ronda";
    protected $fillable = [
        'id',
        'monto',
        'accion_jugador',
        'ronda_id',
        'user_id',
    ];

    protected $hidden = [
        'created_at',
        'updated_at',
    ];

    public function user(){
        return $this->belongsTo(User::class );
    }
    public static function find_apuesta_mayor($ronda_id)
    {        
        $model_ra = self::where('ronda_id', $ronda_id)
        ->orderBy('monto','desc')
        ->first();
        return $model_ra;
    }
    public function ronda(){
        return $this->belongsTo(Ronda::class);
    }


}
