<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MostrarCartasComunitariasRiver implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     */
    public $mesaId;
    public $partida;
    public $cartas_comunitarias;
    public function __construct($mesaId, $partida, $cartas_comunitarias)
    {
        $this->mesaId = $mesaId;
        $this->partida = $partida;
        $this->cartas_comunitarias = $cartas_comunitarias;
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

    public function broadcastWith(): array
    {
        return [
            'partida' => $this->partida,
            'cartas_comunitarias' => $this->cartas_comunitarias,
        ];
    }
    public function broadcastAs(): string
    {
        return 'mostrar-cartas-comunitarias-river';
    }
}
