<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * @var array<int, string>
     */
    protected $except = [
        "/get_user","/ingresar_sala","get_sala","/iniciar_juego","/pasar_turno","/declarar_ganador_rival","igualar_apuesta",
    ];
}
