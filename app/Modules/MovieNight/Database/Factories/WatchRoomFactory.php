<?php

namespace App\Modules\MovieNight\Database\Factories;

use App\Models\User;
use App\Modules\MovieNight\Enums\RoomKind;
use App\Modules\MovieNight\Enums\RoomStatus;
use App\Modules\MovieNight\Models\Movie;
use App\Modules\MovieNight\Models\WatchRoom;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<WatchRoom>
 */
class WatchRoomFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<WatchRoom>
     */
    protected $model = WatchRoom::class;

    /**
     * Define the model's default state: a fresh public party room.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'movie_id' => Movie::factory(),
            'host_id' => User::factory(),
            'code' => 'NIGHT-'.Str::upper(Str::random(6)),
            'name' => null,
            'kind' => RoomKind::Party,
            'status' => RoomStatus::Waiting,
            'is_playing' => false,
            'position_seconds' => 0,
            'state_updated_at' => now(),
            'ended_at' => null,
        ];
    }

    /**
     * A personal room bound to a user's private upload.
     */
    public function personal(): static
    {
        return $this->state(fn (array $attributes) => [
            'kind' => RoomKind::Personal,
        ]);
    }

    /**
     * A room that is currently playing.
     */
    public function playing(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => RoomStatus::Playing,
            'is_playing' => true,
            'position_seconds' => 120.0,
            'state_updated_at' => now(),
        ]);
    }

    /**
     * A room whose session has ended.
     */
    public function ended(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => RoomStatus::Ended,
            'is_playing' => false,
            'ended_at' => now(),
        ]);
    }
}
