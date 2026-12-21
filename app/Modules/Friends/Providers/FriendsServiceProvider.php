<?php

namespace App\Modules\Friends\Providers;

use App\Modules\Friends\Models\FriendRequest;
use App\Modules\Friends\Policies\FriendRequestPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class FriendsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        $this->loadRoutesFrom(__DIR__.'/../Routes/web.php');

        Gate::policy(FriendRequest::class, FriendRequestPolicy::class);
    }
}
