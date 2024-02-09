<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Sala extends Model
{
    use HasFactory;

    protected $fillable = [
        'id',
        'codigo',
        'estado',
        'descripcion',
        'jugadores',
        'capacidad',
        'dealer',
        'small_blind',
        'big_blind',
        'jugadores_listos',
    ];

    protected $hidden = [
        'created_at',
        'updated_at',
    ];



    public function sillas(){
        return $this->hasMany(Silla::class);
    }


    public function partidas(){
        return $this->hasMany(Partida::class);
    }
}
