<?php

namespace App\Modules\Friends\Models;

use App\Models\User;
use App\Modules\Friends\Enums\FriendRequestStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A friend request from one user to another. Usually starts as "pending";
 * the receiver accepts or declines it (or the sender cancels it).
 *
 * @property int $id
 * @property int $sender_id
 * @property int $receiver_id
 * @property FriendRequestStatus $status
 * @property Carbon|null $responded_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $sender
 * @property-read User $receiver
 */
#[Fillable(['sender_id', 'receiver_id', 'status', 'responded_at'])]
class FriendRequest extends Model
{
    protected function casts(): array
    {
        return [
            'status' => FriendRequestStatus::class,
            'responded_at' => 'datetime',
        ];
    }

    /**
     * The user who sent the request.
     *
     * @return BelongsTo<User, $this>
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    /**
     * The user who should accept or decline it.
     *
     * @return BelongsTo<User, $this>
     */
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'receiver_id');
    }

    public function isPending(): bool
    {
        return $this->status === FriendRequestStatus::Pending;
    }
}
