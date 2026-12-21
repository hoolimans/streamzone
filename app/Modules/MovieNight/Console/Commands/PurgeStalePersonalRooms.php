<?php

namespace App\Modules\MovieNight\Console\Commands;

use App\Modules\MovieNight\Enums\RoomKind;
use App\Modules\MovieNight\Enums\RoomStatus;
use App\Modules\MovieNight\Jobs\PurgePersonalRoom;
use App\Modules\MovieNight\Models\WatchRoom;
use Illuminate\Console\Command;

/**
 * Hourly safety net for ephemeral personal uploads:
 *
 * 1. Ends personal rooms that have been idle for 30+ minutes (no active member
 *    has been seen in the room recently) and queues their cleanup.
 * 2. Queues cleanup again for personal rooms that ended over an hour ago —
 *    this catches rooms whose first cleanup job failed or was never queued
 *    (for example if the app crashed mid-session).
 */
class PurgeStalePersonalRooms extends Command
{
    protected $signature = 'movienight:purge-stale-rooms';

    protected $description = 'End idle personal MovieNight rooms and purge finished personal uploads';

    public function handle(): int
    {
        $cutoff = now()->subMinutes(30);

        $staleRooms = WatchRoom::query()
            ->where('kind', RoomKind::Personal)
            ->where('status', '!=', RoomStatus::Ended)
            ->where('created_at', '<=', $cutoff)
            ->whereDoesntHave('members', function ($query) use ($cutoff): void {
                $query->whereNull('left_at')
                    ->where(function ($query) use ($cutoff): void {
                        $query->where('last_seen_at', '>=', $cutoff)
                            ->orWhere(function ($query) use ($cutoff): void {
                                $query->whereNull('last_seen_at')->where('joined_at', '>=', $cutoff);
                            });
                    });
            })
            ->get();

        foreach ($staleRooms as $room) {
            $room->forceFill([
                'status' => RoomStatus::Ended,
                'is_playing' => false,
                'ended_at' => now(),
            ])->save();

            PurgePersonalRoom::dispatch($room->id);
        }

        $leftovers = WatchRoom::query()
            ->where('kind', RoomKind::Personal)
            ->where('status', RoomStatus::Ended)
            ->where(function ($query): void {
                $query->where('ended_at', '<=', now()->subHour())
                    ->orWhere(function ($query): void {
                        $query->whereNull('ended_at')->where('updated_at', '<=', now()->subHour());
                    });
            })
            ->get();

        foreach ($leftovers as $room) {
            PurgePersonalRoom::dispatch($room->id);
        }

        $this->info(sprintf(
            'Ended %d idle room(s); queued cleanup for %d idle and %d finished room(s).',
            $staleRooms->count(),
            $staleRooms->count(),
            $leftovers->count(),
        ));

        return self::SUCCESS;
    }
}
