<?php

// An invite link for a room. Maps to `room_invitations`. The random `token` is the secret part of /invitations/{token}.

namespace App\Modules\MovieNight\Models;

use App\Models\User;
use App\Modules\MovieNight\Database\Factories\RoomInvitationFactory;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $room_id
 * @property int $inviter_id
 * @property int|null $invitee_id
 * @property string|null $email
 * @property string $token
 * @property CarbonImmutable|null $accepted_at
 * @property CarbonImmutable|null $expires_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read WatchRoom $room
 * @property-read User $inviter
 * @property-read User|null $invitee
 */
#[Fillable(['room_id', 'inviter_id', 'invitee_id', 'email', 'token', 'accepted_at', 'expires_at'])]
class RoomInvitation extends Model
{
    /** @use HasFactory<RoomInvitationFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'accepted_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    protected static function newFactory(): RoomInvitationFactory
    {
        return RoomInvitationFactory::new();
    }

    /**
     * @return BelongsTo<WatchRoom, $this>
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(WatchRoom::class, 'room_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inviter_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function invitee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invitee_id');
    }

    public function isAccepted(): bool
    {
        return $this->accepted_at !== null;
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }
}
