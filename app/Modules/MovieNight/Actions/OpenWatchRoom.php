<?php

// Business step: open a room for a movie. In one all-or-nothing transaction it creates the room, adds the host as a member, and generates the first invite link.

namespace App\Modules\MovieNight\Actions;

use App\Models\User;
use App\Modules\MovieNight\Enums\RoomKind;
use App\Modules\MovieNight\Enums\RoomRole;
use App\Modules\MovieNight\Enums\RoomStatus;
use App\Modules\MovieNight\Models\Movie;
use App\Modules\MovieNight\Models\WatchRoom;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OpenWatchRoom
{
    /**
     * Open a fresh room for a movie: creates the room, adds the host as a
     * member and generates the initial shareable invitation link.
     */
    public function __invoke(
        Movie $movie,
        User $host,
        RoomKind $kind = RoomKind::Party,
        ?string $name = null,
    ): WatchRoom {
        // DB::transaction = all-or-nothing. If any insert below fails, nothing
        // is saved, so we never end up with a room that has no host or no invite.
        return DB::transaction(function () use ($movie, $host, $kind, $name): WatchRoom {
            // 1. The room itself. `generateCode()` makes a unique readable code
            //    like NIGHT-7K2QAB that appears in the URL /rooms/{code}.
            $room = WatchRoom::query()->create([
                'movie_id' => $movie->id,
                'host_id' => $host->id,
                'code' => WatchRoom::generateCode(),
                'name' => $name ?? $movie->title,
                'kind' => $kind,
                'status' => RoomStatus::Waiting,
                'state_updated_at' => now(),
            ]);

            // 2. The host is also a member of the room (role = host). This row
            //    is what lets WatchRoomPolicy know they're allowed in.
            $room->members()->create([
                'user_id' => $host->id,
                'role' => RoomRole::Host,
                'joined_at' => now(),
                'last_seen_at' => now(),
            ]);

            // 3. A first shareable invite link. The random token is the secret
            //    part of /invitations/{token}; it expires after one week.
            $room->invitations()->create([
                'inviter_id' => $host->id,
                'token' => Str::random(48),
                'expires_at' => now()->addWeek(),
            ]);

            return $room;
        });
    }
}
