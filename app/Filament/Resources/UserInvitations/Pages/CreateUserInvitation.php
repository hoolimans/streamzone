<?php

namespace App\Filament\Resources\UserInvitations\Pages;

use App\Filament\Resources\UserInvitations\UserInvitationResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreateUserInvitation extends CreateRecord
{
    protected static string $resource = UserInvitationResource::class;

    protected static bool $canCreateAnother = false;

    /**
     * Fill in the secret token, the admin who invited them, and the 7-day expiry.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $email = is_string($data['email'] ?? null) ? $data['email'] : '';

        $data['email'] = Str::lower(trim($email));
        $data['token'] = Str::random(48);
        $data['invited_by'] = auth('admin')->id();
        $data['expires_at'] = now()->addWeek();

        return $data;
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Invitation created — copy the invite link from the list and send it to them.';
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
