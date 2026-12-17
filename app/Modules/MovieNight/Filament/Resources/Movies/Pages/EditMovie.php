<?php

// The "edit movie" page in the admin panel, with a delete button in the header.

namespace App\Modules\MovieNight\Filament\Resources\Movies\Pages;

use App\Modules\MovieNight\Filament\Resources\Movies\MovieResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditMovie extends EditRecord
{
    protected static string $resource = MovieResource::class;

    /**
     * @return array<int, DeleteAction>
     */
    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
