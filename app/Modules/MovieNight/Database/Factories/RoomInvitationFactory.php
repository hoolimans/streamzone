<?php

namespace App\Modules\MovieNight\Database\Factories;

use App\Models\User;
use App\Modules\MovieNight\Models\RoomInvitation;
use App\Modules\MovieNight\Models\WatchRoom;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<RoomInvitation>
 */
class RoomInvitationFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<RoomInvitation>
     */
    protected $model = RoomInvitation::class;

    /**
     * Define the model's default state: an open invitation that expires in a week.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'room_id' => WatchRoom::factory(),
            'inviter_id' => User::factory(),
            'invitee_id' => null,
            'email' => null,
            'token' => Str::random(48),
            'accepted_at' => null,
            'expires_at' => now()->addWeek(),
        ];
    }

    /**
     * An invitation that has already been accepted.
     */
    public function accepted(): static
    {
        return $this->state(fn (array $attributes) => [
            'accepted_at' => now(),
        ]);
    }

    /**
     * An invitation whose link has expired.
     */
    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'expires_at' => now()->subDay(),
        ]);
    }
}
