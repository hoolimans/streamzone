<?php

namespace App\Modules\MovieNight\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One chat message inside a watch room.
 *
 * @property int $id
 * @property int $room_id
 * @property int $user_id
 * @property string $body
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read WatchRoom $room
 * @property-read User $user
 */
#[Fillable(['room_id', 'user_id', 'body'])]
class RoomMessage extends Model
{
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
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
