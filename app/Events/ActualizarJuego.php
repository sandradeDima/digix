<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ActualizarJuego implements  ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     */

    public $mesaId;
    public $partida;
    public $detalles;

    public function __construct($mesa, $partida,$detalles)
    {
        $this->mesaId = $mesa->id;
        $this->partida = $partida;
        $this->detalles = $detalles;

    }



    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new Channel('channel-mesa-'.$this->mesaId),
        ];
    }

    public function broadcastAs(): string
    {
        return 'actualizar-juego';
    }


}
