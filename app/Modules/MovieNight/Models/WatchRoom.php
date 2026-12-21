<?php

// One MovieNight session for a movie. Maps to `watch_rooms`. Routes look a room up by its `code` (see getRouteKeyName below) instead of its numeric id.

namespace App\Modules\MovieNight\Models;

use App\Models\User;
use App\Modules\MovieNight\Database\Factories\WatchRoomFactory;
use App\Modules\MovieNight\Enums\RoomKind;
use App\Modules\MovieNight\Enums\RoomStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $movie_id
 * @property int $host_id
 * @property string $code
 * @property string|null $name
 * @property RoomKind $kind
 * @property RoomStatus $status
 * @property bool $is_playing
 * @property float $position_seconds
 * @property CarbonImmutable|null $state_updated_at
 * @property CarbonImmutable|null $ended_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Movie $movie
 * @property-read User $host
 */
#[Fillable([
    'movie_id',
    'host_id',
    'code',
    'name',
    'kind',
    'status',
    'is_playing',
    'position_seconds',
    'state_updated_at',
    'ended_at',
])]
class WatchRoom extends Model
{
    /** @use HasFactory<WatchRoomFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => RoomKind::class,
            'status' => RoomStatus::class,
            'is_playing' => 'boolean',
            'position_seconds' => 'float',
            'state_updated_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    /**
     * @return BelongsTo<Movie, $this>
     */
    public function movie(): BelongsTo
    {
        return $this->belongsTo(Movie::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function host(): BelongsTo
    {
        return $this->belongsTo(User::class, 'host_id');
    }

    /**
     * @return HasMany<RoomMember, $this>
     */
    public function members(): HasMany
    {
        return $this->hasMany(RoomMember::class, 'room_id');
    }

    /**
     * @return HasMany<RoomInvitation, $this>
     */
    public function invitations(): HasMany
    {
        return $this->hasMany(RoomInvitation::class, 'room_id');
    }

    /**
     * Chat messages posted in this room.
     *
     * @return HasMany<RoomMessage, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(RoomMessage::class, 'room_id');
    }

    public function isPersonal(): bool
    {
        return $this->kind === RoomKind::Personal;
    }

    public function isEnded(): bool
    {
        return $this->status === RoomStatus::Ended;
    }

    public function isHostedBy(User $user): bool
    {
        return $this->host_id === $user->id;
    }

    /**
     * Build a unique room code such as "NIGHT-7K2QAB".
     */
    public static function generateCode(): string
    {
        do {
            $code = 'NIGHT-'.Str::upper(Str::random(6));
        } while (static::query()->where('code', $code)->exists());

        return $code;
    }

    protected static function newFactory(): WatchRoomFactory
    {
        return WatchRoomFactory::new();
    }
}
