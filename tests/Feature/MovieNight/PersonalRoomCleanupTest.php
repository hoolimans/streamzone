<?php

namespace Tests\Feature\MovieNight;

use App\Models\User;
use App\Modules\MovieNight\Enums\RoomStatus;
use App\Modules\MovieNight\Jobs\PurgePersonalRoom;
use App\Modules\MovieNight\Models\Movie;
use App\Modules\MovieNight\Models\RoomInvitation;
use App\Modules\MovieNight\Models\RoomMember;
use App\Modules\MovieNight\Models\RoomMessage;
use App\Modules\MovieNight\Models\WatchRoom;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PersonalRoomCleanupTest extends TestCase
{
    use RefreshDatabase;

    private function personalRoomWithFiles(): array
    {
        Storage::fake('local');
        Storage::fake('public');

        $host = User::factory()->create();
        $movie = Movie::factory()->personal($host)->create([
            'video_path' => 'movies/private/'.$host->id.'/clip.mp4',
            'poster_path' => 'posters/personal.jpg',
        ]);
        Storage::disk('local')->put($movie->video_path, 'video-bytes');
        Storage::disk('public')->put($movie->poster_path, 'poster-bytes');

        $room = WatchRoom::factory()->personal()->create([
            'movie_id' => $movie->id,
            'host_id' => $host->id,
            'status' => RoomStatus::Playing,
            'is_playing' => true,
        ]);
        RoomMember::factory()->host()->create(['room_id' => $room->id, 'user_id' => $host->id]);
        $guest = User::factory()->create();
        RoomMember::factory()->create(['room_id' => $room->id, 'user_id' => $guest->id]);
        RoomInvitation::factory()->create(['room_id' => $room->id, 'inviter_id' => $host->id]);
        RoomMessage::query()->create(['room_id' => $room->id, 'user_id' => $guest->id, 'body' => 'Hi!']);

        return [$host, $guest, $movie, $room];
    }

    public function test_ending_a_personal_room_queues_its_cleanup(): void
    {
        Queue::fake();
        [, , , $room] = $this->personalRoomWithFiles();
        $host = $room->host;

        $this->actingAs($host)
            ->post(route('rooms.end', ['watchRoom' => $room->code]))
            ->assertRedirect(route('movies.index'));

        $this->assertSame(RoomStatus::Ended, $room->refresh()->status);
        Queue::assertPushed(PurgePersonalRoom::class, fn (PurgePersonalRoom $job): bool => $job->roomId === $room->id);
    }

    public function test_ending_a_party_room_does_not_queue_any_cleanup(): void
    {
        Queue::fake();
        $host = User::factory()->create();
        $room = WatchRoom::factory()->create(['host_id' => $host->id]);

        $this->actingAs($host)->post(route('rooms.end', ['watchRoom' => $room->code]))->assertRedirect();

        Queue::assertNotPushed(PurgePersonalRoom::class);
        $this->assertDatabaseHas('movies', ['id' => $room->movie_id]);
    }

    public function test_the_cleanup_job_deletes_the_room_movie_files_and_related_rows(): void
    {
        [, $guest, $movie, $room] = $this->personalRoomWithFiles();
        $room->forceFill(['status' => RoomStatus::Ended, 'ended_at' => now()])->save();

        (new PurgePersonalRoom($room->id))->handle();

        $this->assertDatabaseMissing('watch_rooms', ['id' => $room->id]);
        $this->assertDatabaseMissing('movies', ['id' => $movie->id]);
        $this->assertDatabaseMissing('room_members', ['user_id' => $guest->id]);
        $this->assertDatabaseCount('room_invitations', 0);
        $this->assertDatabaseCount('room_messages', 0);

        Storage::disk('local')->assertMissing('movies/private/'.$room->host_id.'/clip.mp4');
        Storage::disk('public')->assertMissing('posters/personal.jpg');
    }

    public function test_the_cleanup_job_is_safe_to_run_twice_and_ignores_other_rooms(): void
    {
        [$host, , $movie, $room] = $this->personalRoomWithFiles();
        $room->forceFill(['status' => RoomStatus::Ended, 'ended_at' => now()])->save();
        $partyMovie = Movie::factory()->create();
        $partyRoom = WatchRoom::factory()->ended()->create(['movie_id' => $partyMovie->id, 'host_id' => $host->id]);

        // A personal room that hasn't ended yet must not be purged by accident.
        $activeRoom = WatchRoom::factory()->personal()->create([
            'movie_id' => Movie::factory()->personal($host)->create()->id,
            'host_id' => $host->id,
        ]);

        (new PurgePersonalRoom($room->id))->handle();
        (new PurgePersonalRoom($room->id))->handle(); // second run: already gone, no errors
        (new PurgePersonalRoom($partyRoom->id))->handle();
        (new PurgePersonalRoom($activeRoom->id))->handle();

        $this->assertDatabaseMissing('watch_rooms', ['id' => $room->id]);
        $this->assertDatabaseMissing('movies', ['id' => $movie->id]);
        $this->assertDatabaseHas('watch_rooms', ['id' => $partyRoom->id]);
        $this->assertDatabaseHas('movies', ['id' => $partyMovie->id]);
        $this->assertDatabaseHas('watch_rooms', ['id' => $activeRoom->id]);
    }

    public function test_the_sweeper_ends_idle_personal_rooms_and_queues_cleanup(): void
    {
        Queue::fake();
        [$host, , , $room] = $this->personalRoomWithFiles();

        // Room created 2 hours ago; the host was last seen 45 minutes ago.
        WatchRoom::query()->whereKey($room->id)->update(['created_at' => now()->subHours(2)]);
        RoomMember::query()->where('room_id', $room->id)->update(['last_seen_at' => now()->subMinutes(45)]);

        $this->artisan('movienight:purge-stale-rooms')->assertSuccessful();

        $room->refresh();
        $this->assertSame(RoomStatus::Ended, $room->status);
        $this->assertFalse($room->is_playing);
        $this->assertNotNull($room->ended_at);

        Queue::assertPushed(PurgePersonalRoom::class, fn (PurgePersonalRoom $job): bool => $job->roomId === $room->id);
    }

    public function test_the_sweeper_keeps_rooms_with_someone_recently_seen_or_brand_new(): void
    {
        Queue::fake();
        $host = User::factory()->create();

        // Active room: created 2 hours ago, but a member was seen 5 minutes ago.
        $activeRoom = WatchRoom::factory()->personal()->create([
            'movie_id' => Movie::factory()->personal($host)->create()->id,
            'host_id' => $host->id,
        ]);
        WatchRoom::query()->whereKey($activeRoom->id)->update(['created_at' => now()->subHours(2)]);
        RoomMember::factory()->host()->create([
            'room_id' => $activeRoom->id,
            'user_id' => $host->id,
            'last_seen_at' => now()->subMinutes(5),
        ]);

        // Brand-new room: created 10 minutes ago and nobody has looked yet.
        $freshRoom = WatchRoom::factory()->personal()->create([
            'movie_id' => Movie::factory()->personal($host)->create()->id,
            'host_id' => $host->id,
        ]);
        WatchRoom::query()->whereKey($freshRoom->id)->update(['created_at' => now()->subMinutes(10)]);
        RoomMember::factory()->host()->create([
            'room_id' => $freshRoom->id,
            'user_id' => $host->id,
            'last_seen_at' => now()->subMinutes(10),
        ]);

        // Party rooms are never touched by the sweeper.
        $partyRoom = WatchRoom::factory()->create(['host_id' => $host->id]);
        WatchRoom::query()->whereKey($partyRoom->id)->update(['created_at' => now()->subDays(3)]);

        $this->artisan('movienight:purge-stale-rooms')->assertSuccessful();

        $this->assertSame(RoomStatus::Waiting, $activeRoom->refresh()->status);
        $this->assertSame(RoomStatus::Waiting, $freshRoom->refresh()->status);
        $this->assertNotSame(RoomStatus::Ended, $partyRoom->refresh()->status);
        Queue::assertNotPushed(PurgePersonalRoom::class);
    }

    public function test_the_sweeper_retries_cleanup_for_personal_rooms_ended_over_an_hour_ago(): void
    {
        Queue::fake();
        [$host, , , $room] = $this->personalRoomWithFiles();
        WatchRoom::query()->whereKey($room->id)->update([
            'status' => RoomStatus::Ended,
            'is_playing' => false,
            'ended_at' => now()->subHours(2),
        ]);

        $recentlyEnded = WatchRoom::factory()->personal()->ended()->create([
            'movie_id' => Movie::factory()->personal($host)->create()->id,
            'host_id' => $host->id,
        ]);
        WatchRoom::query()->whereKey($recentlyEnded->id)->update(['ended_at' => now()->subMinutes(10)]);

        $this->artisan('movienight:purge-stale-rooms')->assertSuccessful();

        Queue::assertPushed(PurgePersonalRoom::class, fn (PurgePersonalRoom $job): bool => $job->roomId === $room->id);
        Queue::assertNotPushed(PurgePersonalRoom::class, fn (PurgePersonalRoom $job): bool => $job->roomId === $recentlyEnded->id);
    }

    public function test_opening_a_room_updates_the_members_last_seen_time(): void
    {
        $host = User::factory()->create();
        $room = WatchRoom::factory()->personal()->create([
            'movie_id' => Movie::factory()->personal($host)->create()->id,
            'host_id' => $host->id,
        ]);
        $member = RoomMember::factory()->host()->create([
            'room_id' => $room->id,
            'user_id' => $host->id,
            'last_seen_at' => now()->subHour(),
        ]);

        $this->actingAs($host)->get(route('rooms.show', ['watchRoom' => $room->code]))->assertOk();

        $this->assertTrue($member->refresh()->last_seen_at->gt(now()->subMinute()));
    }
}
