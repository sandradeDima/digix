<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Cartas extends Model
{
    use HasFactory;

    protected  $fillable = [
        'valor',
        'palo',
    ];

    protected $hidden = [
        'created_at',
        'updated_at',
        'id'
    ];

     //metodos 
     public function obtener_valor(){}
     public function obtener_palo(){}

    //  public function scopeActive($query){
    //     return $query->where('estado','activo');
    // }
       // Método para barajar el mazo
    public static function barajar() {
        $cartas= Cartas::all();
       return  $cartas->shuffle();
    }
    
    // Método para repartir una carta
    public function repartirCarta() {
        return array_pop($this->cartas);  // Retira la última carta del mazo
    }
    

}
