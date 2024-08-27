<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ronda extends Model
{
    use HasFactory;
    protected $table="rondas";
    protected $fillable = [
        'id',
        'nro_ronda',
        'nombre',
        'estado_ronda',
        'es_ganador',
        'cantidad_ficha_bote',
        'partida_id',
        'cartas_comunitarias'
    ];

    protected $hidden = [
        'created_at',
        'updated_at',
    ];

    public function user(){
        return $this->belongsTo(User::class );
    }
}
