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
    ];

    protected $hidden = [
        'created_at',
        'updated_at',
    ];

    public function users()
    {
        return $this->belongsToMany(User::class, 'sala_users', 'sala_id', 'user_id');
    }

    public function partidas(){
        return $this->hasMany(Partida::class);
    }
}
