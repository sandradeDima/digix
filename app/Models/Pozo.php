<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pozo extends Model
{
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
}
