<?php

// Answers "can this user view / control / end this room?" A room is visible to its host and active members; only the host controls playback and can end it.

namespace App\Modules\MovieNight\Policies;

use App\Models\User;
use App\Modules\MovieNight\Models\WatchRoom;

class WatchRoomPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Only the host or an active member may enter a room.
     */
    public function view(User $user, WatchRoom $watchRoom): bool
    {
        if ($watchRoom->isHostedBy($user)) {
            return true;
        }

        return $watchRoom->members()
            ->where('user_id', $user->id)
            ->whereNull('left_at')
            ->exists();
    }

    /**
     * Any authenticated user may open a watch room.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Only the host controls playback.
     */
    public function control(User $user, WatchRoom $watchRoom): bool
    {
        return $watchRoom->isHostedBy($user);
    }

    /**
     * Only the host may invite people to the room.
     */
    public function invite(User $user, WatchRoom $watchRoom): bool
    {
        return $this->control($user, $watchRoom);
    }

    /**
     * Only the host may end the room.
     */
    public function end(User $user, WatchRoom $watchRoom): bool
    {
        return $watchRoom->isHostedBy($user);
    }

    public function delete(User $user, WatchRoom $watchRoom): bool
    {
        return $watchRoom->isHostedBy($user);
    }
}
