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

class EsperandoDealer implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     */

    public $mesaId;
    public $partidaId;
    public $esperando_dealer;
    public function __construct($mesaId, $partidaId,$esperando_dealer)
    {
        $this->mesaId = $mesaId;
        $this->partidaId = $partidaId;
        $this->esperando_dealer = $esperando_dealer;
        //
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
            'esperando-dealer' => $this->esperando_dealer
        ];
    }

    public function broadcastAs(): string{
        return 'esperando-dealer';
    }
}
