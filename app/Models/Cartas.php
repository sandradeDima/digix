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
        'estado',
    ];

    protected $hidden = [
        'created_at',
        'updated_at',
        //'id'
    ];

    //metodos
    public function scopeActive($query)
    {
        return $query->where('estado', 'activo');
    }

    public function obtener_valor() {}
    public function obtener_palo() {}

    //  public function scopeActive($query){
    //     return $query->where('estado','activo');
    // }

    public static function barajar()
    {
        $cartas = Cartas::all();
        return  $cartas->shuffle();
    }
    public static function repartirCartasAJugadores($num_jugadores)
    {
        $cartasBarajadas = self::barajar();
        $jugadorManos = [];
        for ($i = 0; $i < $num_jugadores; $i++) {
            $jugadorManos[$i] = $cartasBarajadas->slice($i * 2, 2);
            //array_push($jugadorManos, (object)$cartasBarajadas->slice($i * 2, 2));
        }
        $cartasRestantes = $cartasBarajadas->slice($num_jugadores * 2);
        //$cartas_restantes= $cartasRestantes->toArray();
        return [
            'jugadorManos' => $jugadorManos,
            'cartasRestantes' => $cartasRestantes
        ];
    }

    public static function repartirCartasComunitarias($cartas_restantes)
    {
        // flop
        $carta_flop = $cartas_restantes->slice(0, 3);
        // turn
        $carta_turn = $cartas_restantes->slice(3, 1);
        // river
        $carta_river = $cartas_restantes->slice(4, 1);
        $comunitarias = $carta_flop->merge($carta_turn)->merge($carta_river);
        $coeb = get_object_vars($carta_flop);
        return [
            'flop' => $carta_flop,
            'turn' => $carta_turn,
            'river' => $carta_river,
            'comunitarias' => $comunitarias
        ];
    }


    // Método para repartir una carta
    public function repartirCarta()
    {
        return array_pop($this->cartas);  // Retira la última carta del mazo
    }
    public function cartas_privadas()
    {
        return $this->hasMany(CartaPrivada::class);
        // 'carta_id','id'
    }
}
