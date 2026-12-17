<?php

// Connects a user to a room — i.e. "this person is watching". Maps to the `room_members` table. One row per (room, user).

namespace App\Modules\MovieNight\Models;

use App\Models\User;
use App\Modules\MovieNight\Database\Factories\RoomMemberFactory;
use App\Modules\MovieNight\Enums\RoomRole;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $room_id
 * @property int $user_id
 * @property RoomRole $role
 * @property CarbonImmutable|null $joined_at
 * @property CarbonImmutable|null $left_at
 * @property CarbonImmutable|null $last_seen_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read WatchRoom $room
 * @property-read User $user
 */
#[Fillable(['room_id', 'user_id', 'role', 'joined_at', 'left_at', 'last_seen_at'])]
class RoomMember extends Model
{
    /** @use HasFactory<RoomMemberFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => RoomRole::class,
            'joined_at' => 'datetime',
            'left_at' => 'datetime',
            'last_seen_at' => 'datetime',
        ];
    }

    protected static function newFactory(): RoomMemberFactory
    {
        return RoomMemberFactory::new();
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
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
