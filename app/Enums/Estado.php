<?php

namespace App\Enums;
enum Estado: string
{
    case DISPONIBLE = 'disponible';
    case OCUPADO = 'ocupado';

    
    public static function toArray(): array {
        $a = [];
        foreach (self::cases() as $case) {
            $a[$case->value] = $case->name;
        }
        return $a;
    }
  
}
