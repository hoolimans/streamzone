<?php

namespace App\Filament\Resources\UserInvitations\Schemas;

use App\Models\User;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rule;

class UserInvitationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('email')
                    ->label('Email address of the person you want to invite')
                    ->email()
                    ->required()
                    ->maxLength(255)
                    ->rules([fn (): array => [Rule::unique(User::class, 'email')]])
                    ->helperText('The invite link is shown on the next screen — copy it and send it to them. Opening the link lets them choose a name + password and creates their regular StreamZone account.'),
            ]);
    }
}
