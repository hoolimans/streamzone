<?php

namespace Tests\Feature\MovieNight;

use App\Models\User;
use App\Modules\MovieNight\Enums\MovieStatus;
use App\Modules\MovieNight\Enums\MovieVisibility;
use App\Modules\MovieNight\Enums\RoomKind;
use App\Modules\MovieNight\Models\Movie;
use App\Modules\MovieNight\Models\RoomInvitation;
use App\Modules\MovieNight\Models\RoomMember;
use App\Modules\MovieNight\Models\WatchRoom;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PersonalUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_upload_a_video_and_get_a_private_room(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();
        $file = UploadedFile::fake()->create('holiday.mp4', 500, 'video/mp4');

        $response = $this->actingAs($user)->post('/movies', [
            'title' => 'Friday Night',
            'video' => $file,
            'rights' => true,
        ]);

        $movie = Movie::query()->where('title', 'Friday Night')->firstOrFail();
        $room = WatchRoom::query()->where('movie_id', $movie->id)->firstOrFail();

        $response->assertRedirect(route('rooms.show', ['watchRoom' => $room->code]));

        $this->assertSame(MovieVisibility::Private, $movie->visibility);
        $this->assertSame(MovieStatus::Processing, $movie->status);
        $this->assertSame($user->id, $movie->owner_id);
        $this->assertNotNull($movie->video_path);
        Storage::disk('local')->assertExists($movie->video_path);

        $this->assertSame(RoomKind::Personal, $room->kind);
        $this->assertSame($user->id, $room->host_id);
        $this->assertStringStartsWith('NIGHT-', $room->code);

        $this->assertDatabaseHas('room_members', [
            'room_id' => $room->id,
            'user_id' => $user->id,
            'role' => 'host',
            'left_at' => null,
        ]);
        $this->assertSame(1, RoomMember::query()->where('room_id', $room->id)->count());
        $this->assertSame(1, RoomInvitation::query()->where('room_id', $room->id)->count());

        // The owner lands straight in their new room.
        $this->actingAs($user)
            ->get(route('rooms.show', ['watchRoom' => $room->code]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('movienight/Room'));
    }

    public function test_upload_requires_title_video_and_rights(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/movies/upload')
            ->post('/movies', [])
            ->assertSessionHasErrors(['title', 'video', 'rights'])
            ->assertRedirect('/movies/upload');

        $this->assertDatabaseCount('movies', 0);
        $this->assertDatabaseCount('watch_rooms', 0);
    }

    public function test_upload_rejects_non_video_files(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/movies/upload')
            ->post('/movies', [
                'title' => 'Not a video',
                'video' => UploadedFile::fake()->create('notes.txt', 10, 'text/plain'),
                'rights' => true,
            ])
            ->assertSessionHasErrors('video');

        $this->assertDatabaseCount('movies', 0);
    }

    public function test_guests_cannot_upload(): void
    {
        Storage::fake('local');

        $this->post('/movies', [])->assertRedirect('/login');
        $this->get('/movies/upload')->assertRedirect('/login');
    }

    public function test_unverified_users_cannot_upload(): void
    {
        Storage::fake('local');
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get('/movies/upload')->assertRedirect(route('verification.notice'));
    }
}
