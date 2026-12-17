<?php

// The "create official movie" page. Before saving, it fills in the slug, status, visibility and owner automatically.

namespace App\Modules\MovieNight\Filament\Resources\Movies\Pages;

use App\Modules\MovieNight\Enums\MovieStatus;
use App\Modules\MovieNight\Enums\MovieVisibility;
use App\Modules\MovieNight\Filament\Resources\Movies\MovieResource;
use App\Modules\MovieNight\Models\Movie;
use Filament\Resources\Pages\CreateRecord;

class CreateMovie extends CreateRecord
{
    protected static string $resource = MovieResource::class;

    /**
     * Official uploads are always public, ready, and owned by StreamZone.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $title = is_string($data['title'] ?? null) ? $data['title'] : 'Untitled';

        $data['title'] = $title;
        $data['slug'] = Movie::generateSlug($title);
        $data['status'] = MovieStatus::Ready;
        $data['visibility'] = MovieVisibility::Public;
        $data['owner_id'] = null;
        $data['uploaded_by'] = null;

        return $data;
    }
}
