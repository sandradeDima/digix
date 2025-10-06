<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pozo extends Model
{
    protected $table="pozo";
    protected $fillable = ['partida_id', 'ronda_id', 'monto', 'estado'];

    public function players()
    {
        return $this->belongsToMany(User::class, 'pozo_jugador')
            ->withPivot(['monto_contribuido', 'elegible'])
            ->withTimestamps();
    }

    public function partida()
    {
        return $this->belongsTo(Partida::class);
    }

    public function ronda()
    {
        return $this->belongsTo(Ronda::class);
    }

    public function jugadores()
    {
        return $this->hasMany(PozoJugador::class ,'pozo_id', 'id');
    }
    public function ganadores()
    {
        return $this->hasMany(PozoGanador::class, 'pozo_id', 'id');
    }

}
