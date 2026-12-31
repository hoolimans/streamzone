<?php

namespace App\Modules\MovieNight\Events;

use App\Modules\MovieNight\Models\WatchRoom;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Broadcast when the host ends the room so everyone else's player stops and
 * shows the "session ended" state without needing a manual refresh.
 */
class RoomEnded implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public WatchRoom $room) {}

    /**
     * @return array<int, PresenceChannel>
     */
    public function broadcastOn(): array
    {
        return [new PresenceChannel('room.'.$this->room->code)];
    }

    public function broadcastAs(): string
    {
        return 'RoomEnded';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'code' => $this->room->code,
            'ended_at' => $this->room->ended_at?->toIso8601String(),
        ];
    }
}
