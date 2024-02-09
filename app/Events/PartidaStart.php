<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PartidaStart implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $sala;
    public $jugadores;

    /**
     * Create a new event instance.
     */
    public function __construct($sala,$jugadores)
    {
        $this->sala = $sala;
        $this->jugadores = $jugadores;
    }


    /**
     * Get the channels the event should broadcast on.
     *
     * @return Channel
     */
    public function broadcastOn(): Channel
    {
        return new Channel($this->sala->codigo);
        ;
    }

    public function broadcastAs(): string
    {
        return 'partida-start';
    }

    public function broadcastWith(): array
    {
        return [
            'jugadores' => $this->jugadores,
        ];
    }
}
