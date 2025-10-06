<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PozoGanador extends Model
{
    use HasFactory;
    protected $table="pozo_ganador";
    protected $fillable=[
        'id',
        'pozo_id',
        'user_id',
        'estado',
        'monto',
        'jugada'
    ];

    protected $hidden = [
        'created_at',
        'updated_at',
    ];

    public function scopeActive($query){
        return $query->where('estado','activo');
    }

    public function pozo(){
        return $this->belongsTo(Pozo::class);
    }
    public function user(){
        return $this->belongsTo(User::class);
    }
    public function cartas_finales()
    {
        return $this->hasMany(CartaFinal::class, 'pozo_ganador_id', 'id');
    }

}
