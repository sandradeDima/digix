<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Configuraciones extends Model
{

    use HasFactory;

    protected $table="configuraciones";
    protected $fillable = [
        'id',
        'monto_ficha_tope',
        'estado',
        'slug'
    ];

   public function scopeActive($query){
        return $query->where('estado','activo');
    }
   
}
