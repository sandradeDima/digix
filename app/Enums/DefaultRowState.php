<?php

namespace App\Enums;
enum DefaultRowState: string
{
    case Activo = 'activo';
    case Inactivo = 'inactivo';

    public function descripcion(): string {
        return match($this){
            self::Activo => 'Estado normal o activo del registro',
            self::Inactivo => 'Estado de eliminado del registro',
        };
    }

    public static function toArray(): array {
        $a = [];
        foreach (self::cases() as $case) {
            $a[$case->value] = $case->name;
        }
        return $a;
    }
}
