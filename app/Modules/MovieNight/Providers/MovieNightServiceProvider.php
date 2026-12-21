<?php

// Boots the MovieNight module: loads its migrations and routes, and tells Laravel which policy belongs to which model.

namespace App\Modules\MovieNight\Providers;

use App\Modules\MovieNight\Console\Commands\PurgeStalePersonalRooms;
use App\Modules\MovieNight\Models\Movie;
use App\Modules\MovieNight\Models\WatchRoom;
use App\Modules\MovieNight\Policies\MoviePolicy;
use App\Modules\MovieNight\Policies\WatchRoomPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class MovieNightServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        $this->loadRoutesFrom(__DIR__.'/../Routes/web.php');
        $this->commands([PurgeStalePersonalRooms::class]);

        Gate::policy(Movie::class, MoviePolicy::class);
        Gate::policy(WatchRoom::class, WatchRoomPolicy::class);
    }
}
