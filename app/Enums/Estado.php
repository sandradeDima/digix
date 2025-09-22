<?php

namespace App\Enums;
enum Estado: string
{
    case ACTIVO = "activo";
    case DISPONIBLE = 'disponible';
    case OCUPADO = 'ocupado';

    case CANCELADO = "cancelado";
    case SI = "si";
    case NO = "no";

    case CERRADO = "cerrado";

    case SALA_ESPERA ="sala_espera";
    case EN_ESPERA ="en_espera";
    case EN_CURSO ="en_curso";
    case EN_PAUSA ="en_pausa";

    //juegador partida
    case INICIADO ="iniciado";

    

    
    public static function toArray(): array {
        $a = [];
        foreach (self::cases() as $case) {
            $a[$case->value] = $case->name;
        }
        return $a;
    }
  
}
