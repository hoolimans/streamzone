<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * An invitation for a new StreamZone USER (fan), created by an admin in the
 * Filament panel. Opening /invite/{token} lets the invited person create
 * their regular account (users table, web guard).
 *
 * @property int $id
 * @property string $email
 * @property string $token
 * @property int|null $invited_by
 * @property Carbon|null $accepted_at
 * @property Carbon|null $expires_at
 */
#[Fillable(['email', 'token', 'invited_by', 'accepted_at', 'expires_at'])]
class UserInvitation extends Model
{
    protected function casts(): array
    {
        return [
            'accepted_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * The admin who sent this invitation.
     *
     * @return BelongsTo<Admin, $this>
     */
    public function inviter(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'invited_by');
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
