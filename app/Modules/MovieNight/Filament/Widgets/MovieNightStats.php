<?php

// The four stat cards on the Filament dashboard: total movies, official library, personal uploads, active rooms.

namespace App\Modules\MovieNight\Filament\Widgets;

use App\Modules\MovieNight\Enums\MovieVisibility;
use App\Modules\MovieNight\Enums\RoomStatus;
use App\Modules\MovieNight\Models\Movie;
use App\Modules\MovieNight\Models\WatchRoom;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class MovieNightStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    /**
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        return [
            Stat::make('Movies', (string) Movie::query()->count())
                ->description('All uploads')
                ->color('gray'),
            Stat::make('Official library', (string) Movie::query()->where('visibility', MovieVisibility::Public)->count())
                ->description('Public catalog')
                ->color('success'),
            Stat::make('Personal uploads', (string) Movie::query()->where('visibility', MovieVisibility::Private)->count())
                ->description('Private, invite-only')
                ->color('info'),
            Stat::make('Active rooms', (string) WatchRoom::query()->where('status', '!=', RoomStatus::Ended)->count())
                ->description('Not ended yet')
                ->color('warning'),
        ];
    }
}
