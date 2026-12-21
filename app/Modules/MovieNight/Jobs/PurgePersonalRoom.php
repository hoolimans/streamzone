<?php

namespace App\Modules\MovieNight\Jobs;

use App\Modules\MovieNight\Enums\RoomKind;
use App\Modules\MovieNight\Models\WatchRoom;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Deletes a finished personal MovieNight: the room, its members, invitations
 * and chat messages, plus the private movie and its stored files.
 *
 * Runs on the queue (QUEUE_CONNECTION=database) so deleting files never slows
 * down ending a session. Safe to run more than once: if it's already gone,
 * the job simply does nothing.
 */
class PurgePersonalRoom implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $roomId) {}

    public function handle(): void
    {
        $room = WatchRoom::query()->with('movie')->find($this->roomId);

        // Gone already, not a personal room, or somehow not ended: leave it alone.
        if ($room === null || $room->kind !== RoomKind::Personal || ! $room->isEnded()) {
            return;
        }

        $movie = $room->movie;

        $room->members()->delete();
        $room->invitations()->delete();
        $room->messages()->delete();
        $room->delete();

        // Deleting the movie fires Movie::booted()'s deleting hook, which
        // removes the video (and poster if any) from storage.
        if ($movie->isPrivate()) {
            $movie->delete();
        }
    }
}
