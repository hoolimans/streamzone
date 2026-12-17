<?php

// The fields shown when an admin creates or edits a movie. FileUpload stores the poster on the public disk and the video on the private local disk.

namespace App\Modules\MovieNight\Filament\Resources\Movies\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class MovieForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->required()
                    ->maxLength(120)
                    ->columnSpanFull(),

                Textarea::make('synopsis')
                    ->rows(4)
                    ->maxLength(2000)
                    ->columnSpanFull(),

                TextInput::make('year')
                    ->numeric()
                    ->minValue(1888)
                    ->maxValue(2100),

                TextInput::make('genre')
                    ->maxLength(60),

                FileUpload::make('poster_path')
                    ->label('Poster')
                    ->helperText('Optional image shown on the catalog card and movie page.')
                    ->image()
                    ->disk('public')
                    ->directory('posters')
                    ->maxSize(4096)
                    ->columnSpanFull(),

                FileUpload::make('video_path')
                    ->label('Video file')
                    ->helperText('MP4 (H.264/AAC) recommended. Stored privately as an official movie.')
                    ->disk('local')
                    ->directory('movies/official')
                    ->acceptedFileTypes(['video/mp4', 'video/quicktime'])
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->maxSize(4194304)
                    ->columnSpanFull(),
            ]);
    }
}
