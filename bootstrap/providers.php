<?php

// Every service provider that boots with the app. A module gets added here so its routes, migrations and policies are registered.

use App\Modules\MovieNight\Providers\MovieNightServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use App\Providers\FortifyServiceProvider;

return [
    MovieNightServiceProvider::class,
    AppServiceProvider::class,
    AdminPanelProvider::class,
    FortifyServiceProvider::class,
];
