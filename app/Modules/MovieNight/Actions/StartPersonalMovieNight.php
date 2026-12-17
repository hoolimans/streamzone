<?php

// Business step: take a user's uploaded video, save it as a private movie, and immediately open its personal room. Controllers stay thin and call this action.

namespace App\Modules\MovieNight\Actions;

use App\Models\User;
use App\Modules\MovieNight\Enums\MovieStatus;
use App\Modules\MovieNight\Enums\MovieVisibility;
use App\Modules\MovieNight\Enums\RoomKind;
use App\Modules\MovieNight\Models\Movie;
use App\Modules\MovieNight\Models\WatchRoom;
use Illuminate\Support\Facades\DB;

class StartPersonalMovieNight
{
    public function __construct(private readonly OpenWatchRoom $openWatchRoom) {}

    /**
     * Register a user's private, ephemeral upload and open its personal room.
     */
    public function __invoke(User $owner, string $title, string $videoPath): WatchRoom
    {
        return DB::transaction(function () use ($owner, $title, $videoPath): WatchRoom {
            $movie = Movie::query()->create([
                'title' => $title,
                'slug' => Movie::generateSlug($title),
                'video_path' => $videoPath,
                'status' => MovieStatus::Processing,
                'visibility' => MovieVisibility::Private,
                'owner_id' => $owner->id,
                'uploaded_by' => $owner->id,
            ]);

            return ($this->openWatchRoom)($movie, $owner, RoomKind::Personal);
        });
    }
}
