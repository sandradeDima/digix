<?php

namespace App\Enums;
enum Estado: string
{
    case DISPONIBLE = 'disponible';
    case OCUPADO = 'ocupado';

    case CANCELADO = "cancelado";
    case SI = "si";
    case NO = "no";

    case CERRADO = "cerrado";

    
    public static function toArray(): array {
        $a = [];
        foreach (self::cases() as $case) {
            $a[$case->value] = $case->name;
        }
        return $a;
    }
  
}
