<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class GanadoresPorBote implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $mesaId;
    public $partidaId;
    public $estado;
    public $winners;
    public $timestamp;

    public function __construct(int $mesaId, int $partidaId, string $estado, $winners)
    {
        $this->mesaId = $mesaId;
        $this->partidaId = $partidaId;
        $this->estado = $estado;
        $this->winners = $winners;
        $this->timestamp = now()->toIso8601String();
    }

    public function broadcastOn(): array
    {
        return [
            new Channel('channel-mesa-' . $this->mesaId),
        ];
    }

    public function broadcastAs(): string
    {
        return 'ganadores-por-bote';
    }

    public function broadcastWith(): array
    {
        return [
            'mesa_id' => $this->mesaId,
            'partida_id' => $this->partidaId,
            'estado' => $this->estado,
            'winners' => $this->winners,
            'timestamp' => $this->timestamp,
        ];
    }
}

