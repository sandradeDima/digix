<?php

namespace App\Events;

use App\Models\Cartas;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class EmitirEvento implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $canalId;
    public $eventoNombre;
    public $eventoDatos;

    /**
     * Create a new event instance.
     */
    public function __construct($canalId,$eventoNombre,$eventoDatos)
    {
        $this->canalId = $canalId;
        $this->eventoNombre = $eventoNombre;
        $this->eventoDatos = $eventoDatos;
    }


    /**
     * Get the channels the event should broadcast on.
     *
     * @return Channel
     */
    public function broadcastOn(): Channel
    {
        return new Channel($this->canalId );
        ;
    }

    public function broadcastAs(): string
    {
        return $this->eventoNombre ;
    }

    public function broadcastWith(): array
    {
        return [
            'datos' =>  $this->eventoDatos,
        ];
    }
}
