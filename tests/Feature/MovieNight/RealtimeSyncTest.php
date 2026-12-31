<?php

namespace Tests\Feature\MovieNight;

use App\Models\User;
use App\Modules\MovieNight\Events\PlaybackChanged;
use App\Modules\MovieNight\Events\RoomEnded;
use App\Modules\MovieNight\Models\RoomMember;
use App\Modules\MovieNight\Models\WatchRoom;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class RealtimeSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_host_playback_update_broadcasts_playback_changed(): void
    {
        Event::fake([PlaybackChanged::class, RoomEnded::class]);

        $host = User::factory()->create();
        $room = WatchRoom::factory()->create(['host_id' => $host->id]);

        $this->actingAs($host)->patch(route('rooms.playback', ['watchRoom' => $room->code]), [
            'action' => 'play',
            'position' => 30,
        ])->assertRedirect();

        Event::assertDispatched(PlaybackChanged::class, function (PlaybackChanged $event) use ($room): bool {
            $channels = $event->broadcastOn();
            $payload = $event->broadcastWith();

            return $event->room->is($room)
                && $event->action === 'play'
                && $event->broadcastAs() === 'PlaybackChanged'
                && $channels[0] instanceof PresenceChannel
                && $channels[0]->name === 'presence-room.'.$room->code
                && $payload['action'] === 'play'
                && $payload['is_playing'] === true
                && $payload['position_seconds'] === 30.0
                && $payload['status'] === 'playing'
                && is_string($payload['state_updated_at'])
                && is_string($payload['server_time']);
        });
    }

    public function test_pause_and_seek_each_broadcast_their_action(): void
    {
        Event::fake([PlaybackChanged::class]);

        $host = User::factory()->create();
        $room = WatchRoom::factory()->create(['host_id' => $host->id]);
        $url = route('rooms.playback', ['watchRoom' => $room->code]);

        $this->actingAs($host)->patch($url, ['action' => 'play', 'position' => 10])->assertRedirect();
        $this->actingAs($host)->patch($url, ['action' => 'pause', 'position' => 25])->assertRedirect();
        $this->actingAs($host)->patch($url, ['action' => 'seek', 'position' => 80])->assertRedirect();

        Event::assertDispatchedTimes(PlaybackChanged::class, 3);
        Event::assertDispatched(PlaybackChanged::class, fn (PlaybackChanged $event): bool => $event->action === 'play' && $event->broadcastWith()['is_playing'] === true);
        Event::assertDispatched(PlaybackChanged::class, fn (PlaybackChanged $event): bool => $event->action === 'pause' && $event->broadcastWith()['is_playing'] === false && $event->broadcastWith()['position_seconds'] === 25.0);
        Event::assertDispatched(PlaybackChanged::class, fn (PlaybackChanged $event): bool => $event->action === 'seek' && $event->broadcastWith()['position_seconds'] === 80.0);
    }

    public function test_ending_a_room_broadcasts_room_ended(): void
    {
        Event::fake([RoomEnded::class, PlaybackChanged::class]);

        $host = User::factory()->create();
        $room = WatchRoom::factory()->playing()->create(['host_id' => $host->id]);

        $this->actingAs($host)->post(route('rooms.end', ['watchRoom' => $room->code]))->assertRedirect();

        Event::assertDispatched(RoomEnded::class, function (RoomEnded $event) use ($room): bool {
            $channels = $event->broadcastOn();
            $payload = $event->broadcastWith();

            return $event->room->is($room)
                && $event->broadcastAs() === 'RoomEnded'
                && $channels[0] instanceof PresenceChannel
                && $channels[0]->name === 'presence-room.'.$room->code
                && $payload['code'] === $room->code
                && is_string($payload['ended_at']);
        });
    }

    public function test_unauthorised_playback_requests_do_not_broadcast(): void
    {
        Event::fake([PlaybackChanged::class, RoomEnded::class]);

        $host = User::factory()->create();
        $member = User::factory()->create();
        $room = WatchRoom::factory()->create(['host_id' => $host->id]);
        RoomMember::factory()->create(['room_id' => $room->id, 'user_id' => $member->id]);

        $this->actingAs($member)
            ->patch(route('rooms.playback', ['watchRoom' => $room->code]), ['action' => 'play', 'position' => 10])
            ->assertForbidden();

        $this->actingAs($member)
            ->post(route('rooms.end', ['watchRoom' => $room->code]))
            ->assertForbidden();

        Event::assertNotDispatched(PlaybackChanged::class);
        Event::assertNotDispatched(RoomEnded::class);
    }

    public function test_the_presence_channel_only_authorises_the_host_and_active_members(): void
    {
        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb' => [
                'driver' => 'reverb',
                'key' => 'test-key',
                'secret' => 'test-secret',
                'app_id' => 'test-app',
                'options' => [
                    'host' => '127.0.0.1',
                    'port' => 8080,
                    'scheme' => 'http',
                    'useTLS' => false,
                ],
                'client_options' => [],
            ],
        ]);

        // Under phpunit the default broadcasting driver is "null", so the
        // channel rules were registered on that driver at boot. Re-register
        // them now that the default driver is Reverb for this test.
        require base_path('routes/channels.php');

        $host = User::factory()->create(['name' => 'Host Person']);
        $member = User::factory()->create(['name' => 'Member Person']);
        $former = User::factory()->create();
        $outsider = User::factory()->create();

        $room = WatchRoom::factory()->create(['host_id' => $host->id]);
        RoomMember::factory()->host()->create(['room_id' => $room->id, 'user_id' => $host->id]);
        RoomMember::factory()->create(['room_id' => $room->id, 'user_id' => $member->id]);
        RoomMember::factory()->left()->create(['room_id' => $room->id, 'user_id' => $former->id]);

        $payload = [
            'socket_id' => '1234.5678',
            'channel_name' => 'presence-room.'.$room->code,
        ];

        $hostResponse = $this->actingAs($host)->postJson('/broadcasting/auth', $payload);
        $hostResponse->assertOk()->assertJsonStructure(['auth', 'channel_data']);
        $this->assertStringContainsString('"role":"host"', (string) $hostResponse->json('channel_data'));

        $memberResponse = $this->actingAs($member)->postJson('/broadcasting/auth', $payload);
        $memberResponse->assertOk()->assertJsonStructure(['auth', 'channel_data']);
        $this->assertStringContainsString('"role":"guest"', (string) $memberResponse->json('channel_data'));

        $this->actingAs($former)->postJson('/broadcasting/auth', $payload)->assertForbidden();
        $this->actingAs($outsider)->postJson('/broadcasting/auth', $payload)->assertForbidden();
        $this->actingAs($outsider)->postJson('/broadcasting/auth', [
            'socket_id' => '1234.5678',
            'channel_name' => 'presence-room.NIGHT-NOPE00',
        ])->assertForbidden();

        auth()->logout();
        $this->postJson('/broadcasting/auth', $payload)->assertForbidden();
    }
}
