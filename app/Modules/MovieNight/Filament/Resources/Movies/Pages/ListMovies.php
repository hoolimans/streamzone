<?php

// The admin list page for movies, with a "New movie" button in the header.

namespace App\Modules\MovieNight\Filament\Resources\Movies\Pages;

use App\Modules\MovieNight\Filament\Resources\Movies\MovieResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMovies extends ListRecords
{
    protected static string $resource = MovieResource::class;

    /**
     * @return array<int, CreateAction>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
