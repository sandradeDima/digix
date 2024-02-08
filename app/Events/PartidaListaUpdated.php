<?php

namespace App\Events;

use App\Models\Partida;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Nette\Utils\ArrayList;

class PartidaListaUpdated implements  ShouldBroadcast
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
        $partidas = Partida::where('estado', 'disponible')->get();
        return [
            'partidas' => $partidas
        ];
    }

    public function broadcastAs(): string
    {
        return 'partida-lista-updated';
    }
}
