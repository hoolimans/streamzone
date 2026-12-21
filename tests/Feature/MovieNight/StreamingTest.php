<?php

namespace Tests\Feature\MovieNight;

use App\Models\User;
use App\Modules\MovieNight\Models\Movie;
use App\Modules\MovieNight\Models\RoomMember;
use App\Modules\MovieNight\Models\WatchRoom;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StreamingTest extends TestCase
{
    use RefreshDatabase;

    private string $bytes;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->bytes = str_repeat('0123456789', 100); // 1000 bytes
        Storage::disk('local')->put('movies/official/sample.mp4', $this->bytes);
    }

    private function movie(string $slug = 'sample-movie'): Movie
    {
        return Movie::factory()->create([
            'slug' => $slug,
            'video_path' => 'movies/official/sample.mp4',
        ]);
    }

    public function test_the_preview_stream_returns_the_full_file_with_range_headers(): void
    {
        $user = User::factory()->create();
        $this->movie();

        $this->actingAs($user)
            ->get('/movies/sample-movie/preview')
            ->assertOk()
            ->assertHeader('Accept-Ranges', 'bytes')
            ->assertHeader('Content-Length', '1000')
            ->assertHeader('Content-Type', 'video/mp4')
            ->assertStreamedContent($this->bytes);
    }

    public function test_the_preview_stream_supports_byte_ranges(): void
    {
        $user = User::factory()->create();
        $this->movie();

        $partial = $this->actingAs($user)->get('/movies/sample-movie/preview', ['Range' => 'bytes=0-99']);
        $partial->assertStatus(206)
            ->assertHeader('Content-Range', 'bytes 0-99/1000')
            ->assertHeader('Content-Length', '100');
        $this->assertSame(substr($this->bytes, 0, 100), $partial->streamedContent());

        $suffix = $this->actingAs($user)->get('/movies/sample-movie/preview', ['Range' => 'bytes=-50']);
        $suffix->assertStatus(206)
            ->assertHeader('Content-Range', 'bytes 950-999/1000');
        $this->assertSame(substr($this->bytes, -50), $suffix->streamedContent());
    }

    public function test_an_out_of_bounds_range_is_rejected(): void
    {
        $user = User::factory()->create();
        $this->movie();

        $this->actingAs($user)
            ->get('/movies/sample-movie/preview', ['Range' => 'bytes=5000-6000'])
            ->assertStatus(416);
    }

    public function test_private_uploads_can_only_be_previewed_by_their_owner_or_active_room_members(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $formerMember = User::factory()->create();
        $stranger = User::factory()->create();

        $movie = Movie::factory()->personal($owner)->create([
            'slug' => 'private-movie',
            'video_path' => 'movies/official/sample.mp4',
        ]);
        $room = WatchRoom::factory()->personal()->create(['movie_id' => $movie->id, 'host_id' => $owner->id]);
        RoomMember::factory()->create(['room_id' => $room->id, 'user_id' => $member->id]);
        RoomMember::factory()->left()->create(['room_id' => $room->id, 'user_id' => $formerMember->id]);

        $this->actingAs($owner)->get('/movies/private-movie/preview')->assertOk();
        $this->actingAs($member)->get('/movies/private-movie/preview')->assertOk();
        $this->actingAs($formerMember)->get('/movies/private-movie/preview')->assertNotFound();
        $this->actingAs($stranger)->get('/movies/private-movie/preview')->assertNotFound();
    }

    public function test_guests_cannot_access_preview_streams(): void
    {
        $this->movie();

        $this->get('/movies/sample-movie/preview')->assertRedirect('/login');
    }

    public function test_a_movie_without_a_file_returns_404_for_its_preview(): void
    {
        $user = User::factory()->create();
        Movie::factory()->processing()->create(['slug' => 'no-video', 'video_path' => null]);

        $this->actingAs($user)->get('/movies/no-video/preview')->assertNotFound();
    }

    public function test_the_room_stream_is_available_to_the_host_and_active_members_only(): void
    {
        $host = User::factory()->create();
        $member = User::factory()->create();
        $formerMember = User::factory()->create();
        $outsider = User::factory()->create();

        $movie = $this->movie();
        $room = WatchRoom::factory()->create(['movie_id' => $movie->id, 'host_id' => $host->id]);
        RoomMember::factory()->host()->create(['room_id' => $room->id, 'user_id' => $host->id]);
        RoomMember::factory()->create(['room_id' => $room->id, 'user_id' => $member->id]);
        RoomMember::factory()->left()->create(['room_id' => $room->id, 'user_id' => $formerMember->id]);

        $url = route('rooms.stream', ['watchRoom' => $room->code]);

        $this->actingAs($host)->get($url)->assertOk()->assertHeader('Accept-Ranges', 'bytes');
        $this->actingAs($member)->get($url)->assertOk();
        $this->actingAs($formerMember)->get($url)->assertNotFound();
        $this->actingAs($outsider)->get($url)->assertNotFound();

        auth()->logout();
        $this->get($url)->assertRedirect('/login');
    }

    public function test_a_room_whose_movie_has_no_file_returns_404_for_the_stream(): void
    {
        $host = User::factory()->create();
        $movie = Movie::factory()->processing()->create(['video_path' => null]);
        $room = WatchRoom::factory()->create(['movie_id' => $movie->id, 'host_id' => $host->id]);

        $this->actingAs($host)->get(route('rooms.stream', ['watchRoom' => $room->code]))->assertNotFound();
    }
}
