<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PozoJugador extends Model
{
    use HasFactory;

    protected $table="pozo_jugador";
    protected $fillable=[
        'id',
        'pozo_id',
        'user_id',
        'estado',
        'monto_contribuido',
        'elegible'
    ];

    protected $hidden = [
        'created_at',
        'updated_at',
    ];

    public function scopeActive($query){
        return $query->where('estado','activo');
    }

    public function user(){
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
    public function pozo(){
        return $this->belongsTo(Pozo::class, 'pozo_id', 'id');
    }

    

}
