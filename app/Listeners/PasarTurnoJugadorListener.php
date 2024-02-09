<?php

namespace App\Listeners;

use App\Events\PasarTurnoJugador;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class PasarTurnoJugadorListener
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(PasarTurnoJugador $event): void
    {
        //
    }
}
