<?php

// Filament turns this class into the admin Movies section: the form, the table and the pages are wired here.

namespace App\Modules\MovieNight\Filament\Resources\Movies;

use App\Modules\MovieNight\Filament\Resources\Movies\Pages\CreateMovie;
use App\Modules\MovieNight\Filament\Resources\Movies\Pages\EditMovie;
use App\Modules\MovieNight\Filament\Resources\Movies\Pages\ListMovies;
use App\Modules\MovieNight\Filament\Resources\Movies\Schemas\MovieForm;
use App\Modules\MovieNight\Filament\Resources\Movies\Tables\MoviesTable;
use App\Modules\MovieNight\Models\Movie;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class MovieResource extends Resource
{
    protected static ?string $model = Movie::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $navigationLabel = 'Movies';

    protected static ?string $modelLabel = 'movie';

    public static function form(Schema $schema): Schema
    {
        return MovieForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MoviesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMovies::route('/'),
            'create' => CreateMovie::route('/create'),
            'edit' => EditMovie::route('/{record}/edit'),
        ];
    }
}
