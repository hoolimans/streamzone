<?php

namespace App\Modules\MovieNight\Events;

use App\Modules\MovieNight\Models\RoomMessage;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Broadcast when someone posts a chat message in a room.
 *
 * Broadcast over Reverb to the room's presence channel ("room.{code}"):
 * Echo clients join with `echo.join('room.' + code)` and listen for
 * `RoomMessagePosted` to append new messages live.
 */
class RoomMessagePosted implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public RoomMessage $message) {}

    /**
     * @return array<int, PresenceChannel>
     */
    public function broadcastOn(): array
    {
        return [new PresenceChannel('room.'.$this->message->room->code)];
    }

    public function broadcastAs(): string
    {
        return 'RoomMessagePosted';
    }

    /**
     * The payload sent to the frontend.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        $this->message->loadMissing('user:id,name');

        return [
            'id' => $this->message->id,
            'body' => $this->message->body,
            'user' => [
                'id' => $this->message->user->id,
                'name' => $this->message->user->name,
            ],
            'created_at' => $this->message->created_at?->toIso8601String(),
        ];
    }
}
