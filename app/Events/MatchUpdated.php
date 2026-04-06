<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MatchUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $mesaId;
    public $snapshot;
    public $timestamp;

    /**
     * Create a new event instance.
     */
    public function __construct($mesaId, $snapshot, $timestamp = null)
    {
        $this->mesaId = $mesaId;
        $this->snapshot = $snapshot;
        $this->timestamp = $timestamp ?? now()->toIso8601String();
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new Channel('channel-mesa-' . $this->mesaId),
        ];
    }

    public function broadcastAs(): string
    {
        return 'match_updated';
    }

    public function broadcastWith(): array
    {
        return [
            'mesa_id' => $this->mesaId,
            'snapshot' => $this->snapshot,
            'timestamp' => $this->timestamp,
        ];
    }
}
