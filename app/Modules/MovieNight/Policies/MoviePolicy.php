<?php

// Answers "can this user do X to this Movie?" for every movie action. Controllers ask via $user->can('view', $movie). Regular users only; Admins are checked here too for Filament.

namespace App\Modules\MovieNight\Policies;

use App\Models\Admin;
use App\Models\User;
use App\Modules\MovieNight\Models\Movie;
use Illuminate\Database\Eloquent\Builder;

class MoviePolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User|Admin $user): bool
    {
        return true;
    }

    /**
     * Admins (Filament panel) see every movie. A regular user sees movies in
     * the public library, their own uploads, or rooms they are a member of.
     */
    public function view(User|Admin $user, Movie $movie): bool
    {
        if ($user instanceof Admin) {
            return true;
        }

        if ($movie->isPublic() || $movie->owner_id === $user->id) {
            return true;
        }

        return $movie->watchRooms()
            ->whereHas('members', function (Builder $query) use ($user): void {
                $query->where('user_id', $user->id)->whereNull('left_at');
            })
            ->exists();
    }

    /**
     * Any authenticated user may upload a personal movie; admins manage the
     * official library from the admin panel.
     */
    public function create(User|Admin $user): bool
    {
        return true;
    }

    /**
     * Admins manage every movie; users may only change their own uploads.
     */
    public function update(User|Admin $user, Movie $movie): bool
    {
        if ($user instanceof Admin) {
            return true;
        }

        return $movie->owner_id !== null && $movie->owner_id === $user->id;
    }

    public function delete(User|Admin $user, Movie $movie): bool
    {
        return $this->update($user, $movie);
    }

    public function deleteAny(User|Admin $user): bool
    {
        return $user instanceof Admin;
    }
}
