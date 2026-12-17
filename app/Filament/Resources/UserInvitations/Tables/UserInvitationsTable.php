<?php

namespace App\Filament\Resources\UserInvitations\Tables;

use App\Models\UserInvitation;
use Filament\Actions\DeleteAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UserInvitationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('email')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('token')
                    ->label('Invite link')
                    ->formatStateUsing(fn (UserInvitation $record): string => route('user-invitations.accept', ['token' => $record->token]))
                    ->copyable()
                    ->copyMessage('Invite link copied')
                    ->limit(42)
                    ->tooltip('Click to copy the full invite link'),

                TextColumn::make('accepted_at')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (UserInvitation $record): string => $record->isAccepted() ? 'accepted' : ($record->isExpired() ? 'expired' : 'pending'))
                    ->color(fn (UserInvitation $record): string => $record->isAccepted() ? 'success' : ($record->isExpired() ? 'danger' : 'warning')),

                TextColumn::make('expires_at')
                    ->dateTime()
                    ->sortable(),

                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                DeleteAction::make(),
            ]);
    }
}
