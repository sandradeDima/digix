<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Partida extends Model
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
        return $this->belongsToMany(User::class, 'partida_users', 'partida_id', 'user_id');
    }

    public function cartas()
    {
        return $this->belongsToMany(Cartas::class, 'partida_cartas', 'partida_id', 'carta_id');
    }

    public function sala(){
        return $this->belongsTo(Sala::class);
    }
}
