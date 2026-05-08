<?php

namespace App\Enums;
enum Estado: string
{
    case ACTIVO = "activo";
    case INACTIVO = "inactivo";
    case DISPONIBLE = 'disponible';
    case OCUPADO = 'ocupado';

    case CANCELADO = "cancelado";
    case SI = "si";
    case NO = "no";

    case CERRADO = "cerrado";

    case SALA_ESPERA = "sala_espera";
    case EN_ESPERA = "en_espera";
    case EN_CURSO = "en_curso";
    case EN_PAUSA = "en_pausa";

    //juegador partida
    case INICIADO = "iniciado";

    case RETIRADO = "retirado";



    //ESTADO RONDA
    case PENDIENTE = "pendiente";
    // case EN_CURSO ="en_curso";

    //jugador partida
    case FINALIZADO = "finalizado";



    case PRE_FLOP = "preflop";
    case FLOP = "flop";
    case TURN = "turn";
    case RIVER = "river";


    //ESTADO DE MESA
    // case DISPONIBLE ="disponible"; //tomaremos el estado ya definido
    case LISTA = "lista";
    case ACTIVA = "activa";
    case PAUSADA = "pausada";
    case FINALIZADA = "finalizada";
    case CERRADA = "cerrada";

    //ESTADO DE PARTIDA
    case ESPERANDO_INICIO = 'esperando_inicio';
    //case ACTIVA ="activa";  //tomaremos el estado ya definido
    //case PAUSADA ="pausada"; //tomaremos el estado ya definido
    case ESPERANDO_COUPIER = "esperando_coupier";
    case ESPERANDO_GANADOR = "esperando_ganador";
    // case FINALIZADA ="finalizada";


    //ESTADO POZO
    case ABIERTO = "abierto";
    // case CERRADO ="cerrado";  //tomaremos el estado ya definido
    case MAIN = "main";
    case SIDE = "side";



    //ESTADO TRANSACCION
    case INGRESO = "ingreso";
    case SALIDA = "salida";
    case RETIRO = "retiro";


    //ESTADO APUESTA EN RONDA

    case PASAR = "pasar";       // Check
    case APOSTAR = "apostar";   // Bet (el primero en poner dinero)
    case IGUALAR = "igualar";   // Call
    case SUBIR = "subir";       // Raise
    case RETIRARSE = "retirarse"; // Fold
    case ALL_IN = "all_in";     // All-in
    case SMALL_BLIND = "small_blind";
    case BIG_BLIND = "big_blind";



    // Estado jugador partida
    case ASIGNAR = 'asignar';
    case QUITAR = 'quitar';





    public static function toArray(): array
    {
        $a = [];
        foreach (self::cases() as $case) {
            $a[$case->value] = $case->name;
        }
        return $a;
    }

}
