<?php

namespace Tests\Feature\MovieNight;

use App\Models\User;
use App\Modules\MovieNight\Enums\RoomStatus;
use App\Modules\MovieNight\Events\RoomMessagePosted;
use App\Modules\MovieNight\Models\RoomMember;
use App\Modules\MovieNight\Models\RoomMessage;
use App\Modules\MovieNight\Models\WatchRoom;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RoomChatTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{0: User, 1: WatchRoom, 2: User} host, room, member
     */
    private function roomWithMember(): array
    {
        $host = User::factory()->create(['name' => 'Host Person']);
        $room = WatchRoom::factory()->create(['host_id' => $host->id]);
        RoomMember::factory()->host()->create(['room_id' => $room->id, 'user_id' => $host->id]);
        $member = User::factory()->create(['name' => 'Member Person']);
        RoomMember::factory()->create(['room_id' => $room->id, 'user_id' => $member->id]);

        return [$host, $room, $member];
    }

    public function test_a_member_can_post_a_message_that_is_saved_and_broadcast(): void
    {
        Event::fake([RoomMessagePosted::class]);
        [, $room, $member] = $this->roomWithMember();

        $this->actingAs($member)
            ->from(route('rooms.show', ['watchRoom' => $room->code]))
            ->post(route('rooms.messages.store', ['watchRoom' => $room->code]), ['body' => '  Hello everyone!  '])
            ->assertRedirect(route('rooms.show', ['watchRoom' => $room->code]));

        $this->assertDatabaseHas('room_messages', [
            'room_id' => $room->id,
            'user_id' => $member->id,
            'body' => 'Hello everyone!',
        ]);

        $message = RoomMessage::query()->firstOrFail();

        Event::assertDispatched(RoomMessagePosted::class, function (RoomMessagePosted $event) use ($message, $room): bool {
            return $event->message->is($message)
                && $event->broadcastOn()[0]->name === 'presence-room.'.$room->code
                && $event->broadcastAs() === 'RoomMessagePosted'
                && $event->broadcastWith()['body'] === 'Hello everyone!'
                && $event->broadcastWith()['user']['name'] === 'Member Person';
        });
    }

    public function test_the_host_can_post_messages_too(): void
    {
        Event::fake([RoomMessagePosted::class]);
        [$host, $room] = $this->roomWithMember();

        $this->actingAs($host)
            ->post(route('rooms.messages.store', ['watchRoom' => $room->code]), ['body' => 'Welcome!'])
            ->assertRedirect();

        $this->assertDatabaseHas('room_messages', ['room_id' => $room->id, 'user_id' => $host->id, 'body' => 'Welcome!']);
    }

    public function test_outsiders_and_former_members_cannot_post(): void
    {
        Event::fake([RoomMessagePosted::class]);
        [, $room] = $this->roomWithMember();
        $outsider = User::factory()->create();
        $former = User::factory()->create();
        RoomMember::factory()->left()->create(['room_id' => $room->id, 'user_id' => $former->id]);
        $url = route('rooms.messages.store', ['watchRoom' => $room->code]);

        $this->actingAs($outsider)->post($url, ['body' => 'Let me in'])->assertNotFound();
        $this->actingAs($former)->post($url, ['body' => 'Still here?'])->assertNotFound();

        $this->assertDatabaseCount('room_messages', 0);
        Event::assertNotDispatched(RoomMessagePosted::class);
    }

    public function test_guests_cannot_post_messages(): void
    {
        [, $room] = $this->roomWithMember();

        $this->post(route('rooms.messages.store', ['watchRoom' => $room->code]), ['body' => 'Hi'])
            ->assertRedirect('/login');

        $this->assertDatabaseCount('room_messages', 0);
    }

    public function test_posting_requires_a_non_empty_message_of_at_most_500_characters(): void
    {
        [, $room, $member] = $this->roomWithMember();
        $url = route('rooms.messages.store', ['watchRoom' => $room->code]);

        $this->actingAs($member)->from(route('rooms.show', ['watchRoom' => $room->code]))
            ->post($url, [])->assertSessionHasErrors('body');

        $this->actingAs($member)->from(route('rooms.show', ['watchRoom' => $room->code]))
            ->post($url, ['body' => '     '])->assertSessionHasErrors('body');

        $this->actingAs($member)->from(route('rooms.show', ['watchRoom' => $room->code]))
            ->post($url, ['body' => str_repeat('a', 501)])->assertSessionHasErrors('body');

        $this->assertDatabaseCount('room_messages', 0);
    }

    public function test_messages_cannot_be_posted_to_an_ended_room(): void
    {
        Event::fake([RoomMessagePosted::class]);
        [, $room, $member] = $this->roomWithMember();
        $room->forceFill(['status' => RoomStatus::Ended, 'ended_at' => now()])->save();

        $this->actingAs($member)
            ->post(route('rooms.messages.store', ['watchRoom' => $room->code]), ['body' => 'Too late'])
            ->assertStatus(409);

        $this->assertDatabaseCount('room_messages', 0);
    }

    public function test_posting_is_rate_limited_per_user(): void
    {
        Event::fake([RoomMessagePosted::class]);
        [, $room, $member] = $this->roomWithMember();
        $url = route('rooms.messages.store', ['watchRoom' => $room->code]);

        for ($i = 1; $i <= 20; $i++) {
            $this->actingAs($member)->post($url, ['body' => 'Message '.$i])->assertRedirect();
        }

        $this->actingAs($member)->post($url, ['body' => 'One too many'])->assertStatus(429);
        $this->assertSame(20, RoomMessage::query()->where('room_id', $room->id)->count());
    }

    public function test_the_room_page_receives_this_rooms_messages_oldest_first(): void
    {
        [$host, $room, $member] = $this->roomWithMember();
        $otherRoom = WatchRoom::factory()->create(['host_id' => $host->id]);

        $first = RoomMessage::query()->create(['room_id' => $room->id, 'user_id' => $host->id, 'body' => 'First']);
        $second = RoomMessage::query()->create(['room_id' => $room->id, 'user_id' => $member->id, 'body' => 'Second']);
        RoomMessage::query()->create(['room_id' => $otherRoom->id, 'user_id' => $host->id, 'body' => 'Elsewhere']);

        $this->actingAs($member)
            ->get(route('rooms.show', ['watchRoom' => $room->code]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('movienight/Room')
                ->has('messages', 2)
                ->where('messages.0.id', $first->id)
                ->where('messages.0.body', 'First')
                ->where('messages.0.user.name', 'Host Person')
                ->where('messages.1.id', $second->id)
                ->where('messages.1.user.name', 'Member Person')
            );
    }

    public function test_deleting_a_room_deletes_its_messages(): void
    {
        [, $room, $member] = $this->roomWithMember();
        RoomMessage::query()->create(['room_id' => $room->id, 'user_id' => $member->id, 'body' => 'Bye']);

        $room->delete();

        $this->assertDatabaseCount('room_messages', 0);
    }
}
