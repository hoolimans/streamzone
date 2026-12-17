<?php

// The admin movies list: columns, search, filters and row actions.

namespace App\Modules\MovieNight\Filament\Resources\Movies\Tables;

use App\Modules\MovieNight\Enums\MovieStatus;
use App\Modules\MovieNight\Enums\MovieVisibility;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class MoviesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->searchable()
                    ->sortable()
                    ->limit(45),

                TextColumn::make('visibility')
                    ->badge()
                    ->formatStateUsing(fn (MovieVisibility|string $state): string => $state instanceof MovieVisibility ? $state->value : $state),

                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (MovieStatus|string $state): string => $state instanceof MovieStatus ? $state->value : $state),

                TextColumn::make('owner.name')
                    ->label('Owner')
                    ->placeholder('StreamZone (official)'),

                TextColumn::make('year')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(),

                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('visibility')
                    ->options([
                        MovieVisibility::Public->value => 'Public',
                        MovieVisibility::Private->value => 'Private',
                    ]),
                SelectFilter::make('status')
                    ->options([
                        MovieStatus::Processing->value => 'Processing',
                        MovieStatus::Ready->value => 'Ready',
                        MovieStatus::Failed->value => 'Failed',
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
