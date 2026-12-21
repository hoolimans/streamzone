<?php

namespace App\Modules\MovieNight\Events;

use App\Modules\MovieNight\Models\RoomMessage;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Broadcast when someone posts a chat message in a room.
 *
 * Right now broadcasting uses the configured BROADCAST_CONNECTION (log in
 * local dev). Once Reverb is wired up (#3), subscribed room pages will receive
 * this on the "room.{code}" channel and new comments will appear live.
 */
class RoomMessagePosted implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public RoomMessage $message) {}

    /**
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        return [new Channel('room.'.$this->message->room->code)];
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
