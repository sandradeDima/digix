<?php

namespace App\Events;

use App\Models\Partida;
use App\Models\Sala;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Nette\Utils\ArrayList;

class SalaListaUpdated implements  ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;


    /**
     * Create a new event instance.
     */
    public function __construct()
    {

    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return Channel
     */
    public function broadcastOn(): Channel
    {
        return new Channel('lista-partidas');
    }

    public function broadcastWith(): array
    {
        $salas = Sala::all();
        return [
            'salas' => $salas
        ];
    }

    public function broadcastAs(): string
    {
        return 'sala-lista-updated';
    }
}
