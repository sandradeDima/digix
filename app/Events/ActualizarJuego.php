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

class ActualizarJuego implements  ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     */

    public $mesaId;
    public $partida;
    public $jugadores;
    public $cartas_comunitarias;
    public $nro_ronda;
    public $pozosParalelos;

    public function __construct($mesa, $partida,$jugadores,$cartas_comunitarias, $nro_ronda, $pozosParalelos)
    {
        $this->mesaId = $mesa->id;
        $this->partida = $partida;
        $this->jugadores = $jugadores;
        $this->cartas_comunitarias = $cartas_comunitarias;
        $this->nro_ronda = $nro_ronda;
        $this->pozosParalelos = $pozosParalelos ?? null;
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
            'jugadores' => $this->jugadores,
            'cartas_comunitarias' => $this->cartas_comunitarias,
            'nro_ronda' => $this->nro_ronda,
            'pozosParalelos' => $this->pozosParalelos ?? null,
        ];
    }

    public function broadcastAs(): string
    {
        return 'actualizar-juego';
    }


}
