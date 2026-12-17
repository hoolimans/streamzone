<?php

namespace App\Modules\MovieNight\Database\Factories;

use App\Models\User;
use App\Modules\MovieNight\Enums\RoomRole;
use App\Modules\MovieNight\Models\RoomMember;
use App\Modules\MovieNight\Models\WatchRoom;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RoomMember>
 */
class RoomMemberFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<RoomMember>
     */
    protected $model = RoomMember::class;

    /**
     * Define the model's default state: an active guest member.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'room_id' => WatchRoom::factory(),
            'user_id' => User::factory(),
            'role' => RoomRole::Guest,
            'joined_at' => now(),
            'left_at' => null,
            'last_seen_at' => now(),
        ];
    }

    /**
     * The host member of a room.
     */
    public function host(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => RoomRole::Host,
        ]);
    }

    /**
     * A member who has left the room.
     */
    public function left(): static
    {
        return $this->state(fn (array $attributes) => [
            'left_at' => now(),
        ]);
    }
}
