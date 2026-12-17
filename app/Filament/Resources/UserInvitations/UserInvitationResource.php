<?php

namespace App\Filament\Resources\UserInvitations;

use App\Filament\Resources\UserInvitations\Pages\CreateUserInvitation;
use App\Filament\Resources\UserInvitations\Pages\ListUserInvitations;
use App\Filament\Resources\UserInvitations\Schemas\UserInvitationForm;
use App\Filament\Resources\UserInvitations\Tables\UserInvitationsTable;
use App\Models\UserInvitation;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

/**
 * Admin panel section for inviting new USERS (fans). Each invitation email gets
 * a unique link (/invite/{token}); opening it lets the person create a normal
 * user account. Admin accounts are not created here — admins are seeded directly.
 */
class UserInvitationResource extends Resource
{
    protected static ?string $model = UserInvitation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static ?string $navigationLabel = 'User Invitations';

    protected static ?string $modelLabel = 'user invitation';

    public static function form(Schema $schema): Schema
    {
        return UserInvitationForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UserInvitationsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUserInvitations::route('/'),
            'create' => CreateUserInvitation::route('/create'),
        ];
    }
}
