<?php

namespace App\Listeners;

use App\Events\IgualarApuestaJugador;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class IgualarApuestaJugadorListener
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
    public function handle(IgualarApuestaJugador $event): void
    {
        //
    }
}
