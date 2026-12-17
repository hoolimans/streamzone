<?php

// A regular StreamZone user (a fan). Stored in the `users` table and logged in on the `web` guard through Laravel Fortify. Admins are a separate model/table (Admin.php).

namespace App\Models;

use App\Modules\MovieNight\Models\Movie;
use App\Modules\MovieNight\Models\RoomMember;
use App\Modules\MovieNight\Models\WatchRoom;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property CarbonImmutable|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property CarbonImmutable|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * Personal movies uploaded by this user.
     *
     * @return HasMany<Movie, $this>
     */
    public function ownedMovies(): HasMany
    {
        return $this->hasMany(Movie::class, 'owner_id');
    }

    /**
     * Watch rooms hosted by this user.
     *
     * @return HasMany<WatchRoom, $this>
     */
    public function hostedRooms(): HasMany
    {
        return $this->hasMany(WatchRoom::class, 'host_id');
    }

    /**
     * @return HasMany<RoomMember, $this>
     */
    public function roomMemberships(): HasMany
    {
        return $this->hasMany(RoomMember::class);
    }
}
