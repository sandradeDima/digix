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

class PartidaStart implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $sala;
    public $partida;

    /**
     * Create a new event instance.
     */
    public function __construct($sala,$partida)
    {
        $this->sala = $sala;
        $this->partida = $partida;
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
        $cartas = Cartas::all();
        $cartasRevueltas=$cartas->shuffle();

        /////obteniendo los jugadores de la partida
        $jugadores=  $this->partida->users;

        //// obteniendo la cantidad de jugadores en la partida
        $cantidadJugadores = $jugadores->count();

        ///sacando las cartas iniciales acorde a la cantidad de jugadores
        $aux=$cartasRevueltas->random($cantidadJugadores*2);

        ///guardar las cartas que salieron para que no vuelvan a salir
        $this->partida->cartas()->attach($aux);
        /////////////asignar cartas iniciales a cada jugador
        $jugadores->each(function($jugador) use ($aux){
            $jugador["cartas"]=$aux->take(2);
            $aux->splice(0,2);
        });
        return [
            'jugadores' => $this->jugadores,
        ];
    }
}
