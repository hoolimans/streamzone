<?php

namespace App\Modules\Friends\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One direction of a friendship: "user_id has friend_id as a friend".
 * We always store both directions (A->B and B->A) using the helpers below.
 *
 * @property int $id
 * @property int $user_id
 * @property int $friend_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 * @property-read User $friend
 */
#[Fillable(['user_id', 'friend_id'])]
class Friendship extends Model
{
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function friend(): BelongsTo
    {
        return $this->belongsTo(User::class, 'friend_id');
    }

    /**
     * Are these two users already friends?
     */
    public static function areFriends(int $userId, int $otherId): bool
    {
        return static::query()
            ->where('user_id', $userId)
            ->where('friend_id', $otherId)
            ->exists();
    }

    /**
     * Make two users friends by storing both directions (A->B and B->A).
     * Safe to call twice — it won't create duplicates.
     */
    public static function link(int $userAId, int $userBId): void
    {
        static::query()->firstOrCreate(['user_id' => $userAId, 'friend_id' => $userBId]);
        static::query()->firstOrCreate(['user_id' => $userBId, 'friend_id' => $userAId]);
    }

    /**
     * Remove a friendship (both directions). Returns false if they weren't friends.
     */
    public static function unlink(int $userAId, int $userBId): bool
    {
        $deleted = static::query()
            ->where(function ($query) use ($userAId, $userBId): void {
                $query->where('user_id', $userAId)->where('friend_id', $userBId);
            })
            ->orWhere(function ($query) use ($userAId, $userBId): void {
                $query->where('user_id', $userBId)->where('friend_id', $userAId);
            })
            ->delete();

        return $deleted > 0;
    }
}
