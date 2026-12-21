<?php

namespace Tests\Feature\MovieNight;

use App\Models\User;
use App\Modules\MovieNight\Enums\RoomRole;
use App\Modules\MovieNight\Models\Movie;
use App\Modules\MovieNight\Models\RoomInvitation;
use App\Modules\MovieNight\Models\RoomMember;
use App\Modules\MovieNight\Models\WatchRoom;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvitationTest extends TestCase
{
    use RefreshDatabase;

    private function roomWithInvitation(array $invitationAttributes = []): array
    {
        $host = User::factory()->create();
        $movie = Movie::factory()->create();
        $room = WatchRoom::factory()->create(['movie_id' => $movie->id, 'host_id' => $host->id]);
        $invitation = RoomInvitation::factory()->create([
            'room_id' => $room->id,
            'inviter_id' => $host->id,
            ...$invitationAttributes,
        ]);

        return [$host, $room, $invitation];
    }

    public function test_accepting_an_invitation_adds_the_user_to_the_room(): void
    {
        [, $room, $invitation] = $this->roomWithInvitation(['expires_at' => now()->addWeek()]);
        $guest = User::factory()->create();

        $response = $this->actingAs($guest)->get(route('invitations.accept', ['token' => $invitation->token]));

        $response->assertRedirect(route('rooms.show', ['watchRoom' => $room->code]));

        $this->assertDatabaseHas('room_members', [
            'room_id' => $room->id,
            'user_id' => $guest->id,
            'role' => 'guest',
            'left_at' => null,
        ]);
        $invitation->refresh();
        $this->assertNotNull($invitation->accepted_at);
        $this->assertSame($guest->id, $invitation->invitee_id);

        // Now that they're a member, the room page opens for them.
        $this->actingAs($guest)
            ->get(route('rooms.show', ['watchRoom' => $room->code]))
            ->assertOk();
    }

    public function test_accepting_the_same_link_again_does_not_create_a_duplicate_membership(): void
    {
        [, $room, $invitation] = $this->roomWithInvitation();
        $guest = User::factory()->create();
        $url = route('invitations.accept', ['token' => $invitation->token]);

        $this->actingAs($guest)->get($url)->assertRedirect();
        $this->actingAs($guest)->get($url)->assertRedirect();

        $this->assertSame(1, RoomMember::query()->where('room_id', $room->id)->where('user_id', $guest->id)->count());
    }

    public function test_rejoining_a_room_clears_the_left_at_marker(): void
    {
        [, $room, $invitation] = $this->roomWithInvitation();
        $guest = User::factory()->create();
        RoomMember::factory()->left()->create(['room_id' => $room->id, 'user_id' => $guest->id]);

        $this->actingAs($guest)->get(route('invitations.accept', ['token' => $invitation->token]))->assertRedirect();

        $member = RoomMember::query()->where('room_id', $room->id)->where('user_id', $guest->id)->firstOrFail();
        $this->assertNull($member->left_at);
        $this->assertSame(RoomRole::Guest, $member->role);
    }

    public function test_an_expired_invitation_is_gone(): void
    {
        [, $room, $invitation] = $this->roomWithInvitation(['expires_at' => now()->subDay()]);
        $guest = User::factory()->create();

        $this->actingAs($guest)
            ->get(route('invitations.accept', ['token' => $invitation->token]))
            ->assertStatus(410);

        $this->assertDatabaseMissing('room_members', ['room_id' => $room->id, 'user_id' => $guest->id]);
        $this->assertNull($invitation->refresh()->accepted_at);
    }

    public function test_an_unknown_token_returns_404(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/invitations/not-a-real-token')->assertNotFound();
    }

    public function test_guests_must_log_in_before_accepting(): void
    {
        [, , $invitation] = $this->roomWithInvitation();

        $this->get(route('invitations.accept', ['token' => $invitation->token]))->assertRedirect('/login');
    }
}
