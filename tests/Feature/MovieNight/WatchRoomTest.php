<?php

namespace Tests\Feature\MovieNight;

use App\Models\User;
use App\Modules\MovieNight\Enums\RoomKind;
use App\Modules\MovieNight\Enums\RoomRole;
use App\Modules\MovieNight\Enums\RoomStatus;
use App\Modules\MovieNight\Models\Movie;
use App\Modules\MovieNight\Models\RoomInvitation;
use App\Modules\MovieNight\Models\RoomMember;
use App\Modules\MovieNight\Models\WatchRoom;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WatchRoomTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_start_a_party_room_for_a_public_ready_movie(): void
    {
        $user = User::factory()->create();
        $movie = Movie::factory()->create(['slug' => 'big-buck-bunny']);

        $response = $this->actingAs($user)->post('/movies/big-buck-bunny/rooms');

        $room = WatchRoom::query()->firstOrFail();
        $response->assertRedirect(route('rooms.show', ['watchRoom' => $room->code]));

        $this->assertSame($movie->id, $room->movie_id);
        $this->assertSame($user->id, $room->host_id);
        $this->assertSame(RoomKind::Party, $room->kind);
        $this->assertSame(RoomStatus::Waiting, $room->status);
        $this->assertDatabaseHas('room_members', ['room_id' => $room->id, 'user_id' => $user->id, 'role' => 'host']);
        $this->assertSame(1, RoomInvitation::query()->where('room_id', $room->id)->count());
    }

    public function test_a_room_cannot_be_started_for_processing_or_private_movies(): void
    {
        $user = User::factory()->create();
        $processing = Movie::factory()->processing()->create(['slug' => 'processing-movie']);
        $private = Movie::factory()->personal($user)->create(['slug' => 'private-movie']);

        $this->actingAs($user)->post('/movies/processing-movie/rooms')->assertNotFound();
        $this->actingAs($user)->post('/movies/private-movie/rooms')->assertNotFound();

        $this->assertDatabaseCount('watch_rooms', 0);
    }

    public function test_the_room_page_is_only_visible_to_the_host_and_active_members(): void
    {
        $host = User::factory()->create();
        $member = User::factory()->create();
        $former = User::factory()->create();
        $outsider = User::factory()->create();

        $movie = Movie::factory()->create(['title' => 'Movie Night']);
        $room = WatchRoom::factory()->playing()->create(['movie_id' => $movie->id, 'host_id' => $host->id]);
        RoomMember::factory()->host()->create(['room_id' => $room->id, 'user_id' => $host->id]);
        RoomMember::factory()->create(['room_id' => $room->id, 'user_id' => $member->id]);
        RoomMember::factory()->left()->create(['room_id' => $room->id, 'user_id' => $former->id]);
        RoomInvitation::factory()->create(['room_id' => $room->id, 'inviter_id' => $host->id]);

        $url = route('rooms.show', ['watchRoom' => $room->code]);

        $this->actingAs($host)->get($url)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('movienight/Room')
                ->where('room.code', $room->code)
                ->where('isHost', true)
                ->where('streamUrl', route('rooms.stream', ['watchRoom' => $room->code]))
                ->has('members', 2)
            );

        $this->actingAs($member)->get($url)->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('isHost', false));

        $this->actingAs($former)->get($url)->assertNotFound();
        $this->actingAs($outsider)->get($url)->assertNotFound();

        auth()->logout();
        $this->get($url)->assertRedirect('/login');
    }

    public function test_the_host_can_update_playback_state(): void
    {
        $host = User::factory()->create();
        $room = WatchRoom::factory()->create(['host_id' => $host->id]);
        $url = route('rooms.playback', ['watchRoom' => $room->code]);

        $this->actingAs($host)->patch($url, ['action' => 'play', 'position' => 42.5])->assertRedirect();
        $room->refresh();
        $this->assertTrue($room->is_playing);
        $this->assertSame(RoomStatus::Playing, $room->status);
        $this->assertSame(42.5, $room->position_seconds);
        $this->assertNotNull($room->state_updated_at);

        $this->actingAs($host)->patch($url, ['action' => 'pause', 'position' => 55])->assertRedirect();
        $room->refresh();
        $this->assertFalse($room->is_playing);
        $this->assertSame(55.0, $room->position_seconds);

        $this->actingAs($host)->patch($url, ['action' => 'seek', 'position' => 70])->assertRedirect();
        $room->refresh();
        $this->assertFalse($room->is_playing);
        $this->assertSame(70.0, $room->position_seconds);
    }

    public function test_members_and_outsiders_cannot_control_playback(): void
    {
        $host = User::factory()->create();
        $member = User::factory()->create();
        $outsider = User::factory()->create();
        $room = WatchRoom::factory()->create(['host_id' => $host->id]);
        RoomMember::factory()->create(['room_id' => $room->id, 'user_id' => $member->id]);
        $url = route('rooms.playback', ['watchRoom' => $room->code]);

        $this->actingAs($member)->patch($url, ['action' => 'play', 'position' => 10])->assertForbidden();
        $this->actingAs($outsider)->patch($url, ['action' => 'play', 'position' => 10])->assertForbidden();

        auth()->logout();
        $this->patch($url, ['action' => 'play', 'position' => 10])->assertRedirect('/login');

        $this->assertFalse($room->refresh()->is_playing);
    }

    public function test_playback_payload_is_validated(): void
    {
        $host = User::factory()->create();
        $room = WatchRoom::factory()->create(['host_id' => $host->id]);
        $url = route('rooms.playback', ['watchRoom' => $room->code]);

        $this->actingAs($host)
            ->from(route('rooms.show', ['watchRoom' => $room->code]))
            ->patch($url, ['action' => 'rewind', 'position' => -5])
            ->assertSessionHasErrors(['action', 'position']);
    }

    public function test_playback_cannot_change_an_ended_room(): void
    {
        $host = User::factory()->create();
        $room = WatchRoom::factory()->ended()->create(['host_id' => $host->id]);

        $this->actingAs($host)
            ->patch(route('rooms.playback', ['watchRoom' => $room->code]), ['action' => 'play', 'position' => 10])
            ->assertStatus(409);
    }

    public function test_only_the_host_can_end_the_room(): void
    {
        $host = User::factory()->create();
        $member = User::factory()->create();
        $room = WatchRoom::factory()->playing()->create(['host_id' => $host->id]);
        RoomMember::factory()->create(['room_id' => $room->id, 'user_id' => $member->id, 'role' => RoomRole::Guest]);
        $url = route('rooms.end', ['watchRoom' => $room->code]);

        $this->actingAs($member)->post($url)->assertForbidden();
        $this->assertSame(RoomStatus::Playing, $room->refresh()->status);

        $this->actingAs($host)->post($url)->assertRedirect(route('movies.index'));
        $room->refresh();
        $this->assertSame(RoomStatus::Ended, $room->status);
        $this->assertFalse($room->is_playing);
        $this->assertNotNull($room->ended_at);
    }
}
