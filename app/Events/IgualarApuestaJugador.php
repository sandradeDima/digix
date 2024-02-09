<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class IgualarApuestaJugador implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $sala;
    public $pozo;
    public $apuestaGeneral;
    public $cartas;
    /**
     * Create a new event instance.
     */
    public function __construct($sala,$pozo,$apuestaGeneral,$cartas)
    {
        $this->sala = $sala;
        $this->pozo = $pozo;
        $this->apuestaGeneral = $apuestaGeneral;
        $this->cartas = $cartas;
    }


    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new Channel($this->sala->codigo),
        ];
    }

    public function broadcastAs(): string
    {
        return 'igualar-apuesta';
    }

    public function broadcastWith(): array
    {
        return [
            'pozo' => $this->pozo,
            'apuestaGeneral' => $this->apuestaGeneral,
            'cartas' => $this->cartas,
        ];
    }
}
