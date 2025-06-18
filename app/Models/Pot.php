<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pot extends Model
{
    protected $fillable = ['partida_id', 'ronda_id', 'amount', 'status'];

    public function players()
    {
        return $this->belongsToMany(User::class, 'pot_player')
            ->withPivot(['contributed', 'eligible'])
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
