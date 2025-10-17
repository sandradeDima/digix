<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CartaFinal extends Model
{
    use HasFactory;
    protected $table="carta_final";
    protected $fillable=[
        'id',
        'carta_id',
        'pozo_ganador_id',
    ];

    protected $hidden = [
        'created_at',
        'updated_at',
    ];

    public function scopeActive($query){
        return $query->where('estado','activo');
    }

    public function carta(){
        return $this->belongsTo(Cartas::class ,'carta_id','id');
    }
    public function pozo_ganador(){
        return $this->belongsTo(PozoGanador::class);
    }

}
