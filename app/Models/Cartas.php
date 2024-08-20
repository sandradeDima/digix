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


       // Método para barajar el mazo
    public function barajar() {
        shuffle($this->cartas);
    }
    
    // Método para repartir una carta
    public function repartirCarta() {
        return array_pop($this->cartas);  // Retira la última carta del mazo
    }
    

}
