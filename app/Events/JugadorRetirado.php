<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class JugadorRetirado implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     */

    public $mesaId;
    public $partidaId;
    public $jugador_retirado;
    public function __construct($mesaId, $partidaId, $jugador_retirado)
    {
        //
        $this->mesaId = $mesaId;
        $this->partidaId = $partidaId;
        $this->jugador_retirado = $jugador_retirado;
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
    public function broadcastWith(): array{
        return [
            'jugador_retirado' => $this->jugador_retirado
        ];

    }
    public function broadcastAs(): string{
        return 'jugador-retirado';
    }
}
