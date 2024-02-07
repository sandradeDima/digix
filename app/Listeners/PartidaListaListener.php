<?php

namespace App\Listeners;

use App\Events\PartidaListaUpdated;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class PartidaListaListener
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
    public function handle(PartidaListaUpdated $event): void
    {
        //
    }
}
