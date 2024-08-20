<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Juego extends Model
{
    use HasFactory;

    protected $fillable = [
        'nombre_juego',
        'estado_juego',
        'tipo_juego', //poker Texass hold Em
        
    ];

        //metodos 
        public function iniciar_juego(){}
        public function finalizar_juego(){}
        public function distribuir_cartas(){}
        public function calcular_ganador(){}

        
}
