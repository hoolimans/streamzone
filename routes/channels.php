<?php

use App\Models\User;
use App\Modules\MovieNight\Models\WatchRoom;
use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast channels
|--------------------------------------------------------------------------
| Authorization for Reverb channels. When Echo joins "presence-room.{code}",
| Laravel calls this callback with the logged-in user and the {code} from
| the channel name. Returning an array authorizes a presence channel and
| shares that array with everyone in the room as the member's "info".
*/

Broadcast::channel('room.{code}', function (User $user, string $code): array|false {
    $room = WatchRoom::query()->where('code', $code)->first();

    // Only the host and active members may listen to a room.
    if ($room === null || ! $user->can('view', $room)) {
        return false;
    }

    return [
        'id' => $user->id,
        'name' => $user->name,
        'role' => $room->host_id === $user->id ? 'host' : 'guest',
    ];
});
