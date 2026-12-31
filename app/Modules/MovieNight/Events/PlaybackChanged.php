<?php

namespace App\Modules\MovieNight\Events;

use App\Modules\MovieNight\Models\WatchRoom;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Broadcast when the host plays, pauses or seeks. Every member subscribed to
 * the room's presence channel receives this and moves their player to match.
 *
 * The payload is self-contained (state + server_time) so clients can work out
 * the expected position without relying on their own clock being accurate.
 */
class PlaybackChanged implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public WatchRoom $room,
        public string $action,
    ) {}

    /**
     * @return array<int, PresenceChannel>
     */
    public function broadcastOn(): array
    {
        return [new PresenceChannel('room.'.$this->room->code)];
    }

    public function broadcastAs(): string
    {
        return 'PlaybackChanged';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'action' => $this->action,
            'is_playing' => $this->room->is_playing,
            'position_seconds' => $this->room->position_seconds,
            'status' => $this->room->status->value,
            'state_updated_at' => $this->room->state_updated_at?->toIso8601String(),
            'server_time' => now()->toIso8601String(),
        ];
    }
}
