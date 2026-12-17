<?php

namespace App\Filament\Resources\UserInvitations\Pages;

use App\Filament\Resources\UserInvitations\UserInvitationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;

class ListUserInvitations extends ListRecords
{
    protected static string $resource = UserInvitationResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'User Invitations';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Invite someone to create a StreamZone user account. Copy the invite link from the list and send it to them.';
    }

    /**
     * @return array<int, CreateAction>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Invite a user'),
        ];
    }
}
