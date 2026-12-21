<?php

namespace Tests\Feature\Friends;

use App\Models\User;
use App\Modules\Friends\Enums\FriendRequestStatus;
use App\Modules\Friends\Models\FriendRequest;
use App\Modules\Friends\Models\Friendship;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class FriendsTest extends TestCase
{
    use RefreshDatabase;

    private function send(User $sender, User $receiver): FriendRequest
    {
        return FriendRequest::query()->create([
            'sender_id' => $sender->id,
            'receiver_id' => $receiver->id,
            'status' => FriendRequestStatus::Pending,
        ]);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/friends')->assertRedirect('/login');
        $this->post('/friends/requests', ['user_id' => 1])->assertRedirect('/login');
    }

    public function test_the_friends_page_renders_with_empty_props(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/friends')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('friends/Index')
                ->where('friends', [])
                ->where('incomingRequests', [])
                ->where('outgoingRequests', [])
                ->where('search', '')
                ->where('searchResults', [])
            );
    }

    public function test_a_user_can_send_a_friend_request(): void
    {
        $sender = User::factory()->create(['name' => 'Sender']);
        $receiver = User::factory()->create(['name' => 'Receiver']);

        $this->actingAs($sender)
            ->from('/friends')
            ->post('/friends/requests', ['user_id' => $receiver->id])
            ->assertRedirect('/friends');

        $this->assertDatabaseHas('friend_requests', [
            'sender_id' => $sender->id,
            'receiver_id' => $receiver->id,
            'status' => 'pending',
            'responded_at' => null,
        ]);

        // It shows up as outgoing for the sender and incoming for the receiver.
        $this->actingAs($sender)->get('/friends')
            ->assertInertia(fn (Assert $page) => $page
                ->has('outgoingRequests', 1)
                ->where('outgoingRequests.0.user.id', $receiver->id)
                ->where('outgoingRequests.0.user.name', 'Receiver')
            );

        $this->actingAs($receiver)->get('/friends')
            ->assertInertia(fn (Assert $page) => $page
                ->has('incomingRequests', 1)
                ->where('incomingRequests.0.user.id', $sender->id)
                ->where('incomingRequests.0.user.name', 'Sender')
            );
    }

    public function test_a_user_cannot_send_a_request_to_themselves_or_an_unknown_user(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/friends')
            ->post('/friends/requests', ['user_id' => $user->id])
            ->assertSessionHasErrors('user_id');

        $this->actingAs($user)
            ->from('/friends')
            ->post('/friends/requests', ['user_id' => 999999])
            ->assertSessionHasErrors('user_id');

        $this->assertDatabaseCount('friend_requests', 0);
    }

    public function test_a_user_cannot_send_a_duplicate_pending_request(): void
    {
        $sender = User::factory()->create();
        $receiver = User::factory()->create();
        $this->send($sender, $receiver);

        $this->actingAs($sender)
            ->from('/friends')
            ->post('/friends/requests', ['user_id' => $receiver->id])
            ->assertSessionHasErrors('user_id');

        $this->assertDatabaseCount('friend_requests', 1);
    }

    public function test_a_user_cannot_send_a_request_to_an_existing_friend(): void
    {
        $first = User::factory()->create();
        $second = User::factory()->create();
        Friendship::link($first->id, $second->id);

        $this->actingAs($first)
            ->from('/friends')
            ->post('/friends/requests', ['user_id' => $second->id])
            ->assertSessionHasErrors('user_id');

        $this->assertDatabaseCount('friend_requests', 0);
    }

    public function test_sending_a_request_to_someone_who_already_asked_you_accepts_it(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();

        // Bob already asked Alice.
        $request = $this->send($bob, $alice);

        // Alice "sends a request" to Bob -> that's really a yes.
        $this->actingAs($alice)
            ->from('/friends')
            ->post('/friends/requests', ['user_id' => $bob->id])
            ->assertRedirect('/friends');

        $request->refresh();
        $this->assertSame(FriendRequestStatus::Accepted, $request->status);
        $this->assertNotNull($request->responded_at);
        $this->assertDatabaseCount('friend_requests', 1);
        $this->assertTrue(Friendship::areFriends($alice->id, $bob->id));
        $this->assertTrue(Friendship::areFriends($bob->id, $alice->id));
    }

    public function test_the_receiver_can_accept_a_request_and_both_become_friends(): void
    {
        $alice = User::factory()->create(['name' => 'Alice']);
        $bob = User::factory()->create(['name' => 'Bob']);
        $request = $this->send($alice, $bob);

        $this->actingAs($bob)
            ->from('/friends')
            ->post("/friends/requests/{$request->id}/accept")
            ->assertRedirect('/friends');

        $request->refresh();
        $this->assertSame(FriendRequestStatus::Accepted, $request->status);
        $this->assertNotNull($request->responded_at);

        $this->assertDatabaseHas('friendships', ['user_id' => $alice->id, 'friend_id' => $bob->id]);
        $this->assertDatabaseHas('friendships', ['user_id' => $bob->id, 'friend_id' => $alice->id]);
        $this->assertDatabaseCount('friendships', 2);

        // Both see each other in their friends list, and the request is no longer pending.
        $this->actingAs($alice)->get('/friends')
            ->assertInertia(fn (Assert $page) => $page
                ->has('friends', 1)
                ->where('friends.0.id', $bob->id)
                ->has('outgoingRequests', 0)
            );

        $this->actingAs($bob)->get('/friends')
            ->assertInertia(fn (Assert $page) => $page
                ->has('friends', 1)
                ->where('friends.0.id', $alice->id)
                ->has('incomingRequests', 0)
            );
    }

    public function test_only_the_receiver_can_accept_or_decline_a_pending_request(): void
    {
        $sender = User::factory()->create();
        $receiver = User::factory()->create();
        $stranger = User::factory()->create();
        $request = $this->send($sender, $receiver);

        $this->actingAs($sender)->post("/friends/requests/{$request->id}/accept")->assertForbidden();
        $this->actingAs($stranger)->post("/friends/requests/{$request->id}/accept")->assertForbidden();
        $this->actingAs($sender)->post("/friends/requests/{$request->id}/decline")->assertForbidden();
        $this->actingAs($stranger)->post("/friends/requests/{$request->id}/decline")->assertForbidden();

        $this->assertSame(FriendRequestStatus::Pending, $request->refresh()->status);
        $this->assertDatabaseCount('friendships', 0);
    }

    public function test_a_request_that_is_not_pending_cannot_be_answered_again(): void
    {
        $sender = User::factory()->create();
        $receiver = User::factory()->create();
        $request = $this->send($sender, $receiver);
        $request->forceFill(['status' => FriendRequestStatus::Declined, 'responded_at' => now()])->save();

        $this->actingAs($receiver)->post("/friends/requests/{$request->id}/accept")->assertForbidden();
        $this->assertDatabaseCount('friendships', 0);
    }

    public function test_the_receiver_can_decline_a_request(): void
    {
        $sender = User::factory()->create();
        $receiver = User::factory()->create();
        $request = $this->send($sender, $receiver);

        $this->actingAs($receiver)
            ->from('/friends')
            ->post("/friends/requests/{$request->id}/decline")
            ->assertRedirect('/friends');

        $request->refresh();
        $this->assertSame(FriendRequestStatus::Declined, $request->status);
        $this->assertNotNull($request->responded_at);
        $this->assertDatabaseCount('friendships', 0);

        $this->actingAs($receiver)->get('/friends')
            ->assertInertia(fn (Assert $page) => $page->has('incomingRequests', 0));
    }

    public function test_a_declined_request_can_be_sent_again_later(): void
    {
        $sender = User::factory()->create();
        $receiver = User::factory()->create();
        $request = $this->send($sender, $receiver);
        $this->actingAs($receiver)->post("/friends/requests/{$request->id}/decline");

        $this->actingAs($sender)
            ->from('/friends')
            ->post('/friends/requests', ['user_id' => $receiver->id])
            ->assertRedirect('/friends');

        $request->refresh();
        $this->assertSame(FriendRequestStatus::Pending, $request->status);
        $this->assertNull($request->responded_at);
        $this->assertDatabaseCount('friend_requests', 1);
    }

    public function test_the_sender_can_cancel_their_own_pending_request(): void
    {
        $sender = User::factory()->create();
        $receiver = User::factory()->create();
        $stranger = User::factory()->create();
        $request = $this->send($sender, $receiver);

        $this->actingAs($receiver)->delete("/friends/requests/{$request->id}")->assertForbidden();
        $this->actingAs($stranger)->delete("/friends/requests/{$request->id}")->assertForbidden();

        $this->actingAs($sender)
            ->from('/friends')
            ->delete("/friends/requests/{$request->id}")
            ->assertRedirect('/friends');

        $this->assertDatabaseMissing('friend_requests', ['id' => $request->id]);
    }

    public function test_a_user_can_remove_a_friend(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $stranger = User::factory()->create();
        Friendship::link($alice->id, $bob->id);

        // Someone who isn't their friend gets a 404.
        $this->actingAs($alice)->delete("/friends/{$stranger->id}")->assertNotFound();

        $this->actingAs($alice)
            ->from('/friends')
            ->delete("/friends/{$bob->id}")
            ->assertRedirect('/friends');

        $this->assertDatabaseCount('friendships', 0);
        $this->assertFalse(Friendship::areFriends($alice->id, $bob->id));
        $this->assertFalse(Friendship::areFriends($bob->id, $alice->id));
    }

    public function test_search_finds_people_by_name_or_email_with_their_relationship_status(): void
    {
        $alice = User::factory()->create(['name' => 'Alice Smith', 'email' => 'alice@example.test']);
        $bob = User::factory()->create(['name' => 'Bob Jones', 'email' => 'bob@example.test']);
        $charlie = User::factory()->create(['name' => 'Charlie Brown', 'email' => 'charlie@example.test']);
        $dave = User::factory()->create(['name' => 'Dave White', 'email' => 'dave@example.test']);
        $eve = User::factory()->create(['name' => 'Eve Black', 'email' => 'eve@example.test']);

        Friendship::link($alice->id, $bob->id);
        $this->send($alice, $charlie); // Alice sent to Charlie
        $this->send($dave, $alice);    // Dave sent to Alice

        // Search "example.test" matches everyone except Alice herself.
        $this->actingAs($alice)
            ->get('/friends?search=example.test')
            ->assertOk()
            ->assertInertia(function (Assert $page) use ($alice, $bob, $charlie, $dave, $eve): void {
                $page->component('friends/Index')
                    ->where('search', 'example.test')
                    ->has('searchResults', 4);

                $results = collect($page->toArray()['props']['searchResults'])->keyBy('id');

                $this->assertArrayNotHasKey($alice->id, $results->all());
                $this->assertSame('friends', $results[$bob->id]['status']);
                $this->assertSame('request_sent', $results[$charlie->id]['status']);
                $this->assertSame('request_received', $results[$dave->id]['status']);
                $this->assertSame('none', $results[$eve->id]['status']);
            });

        // Case-insensitive search by name.
        $this->actingAs($alice)
            ->get('/friends?search=charlie')
            ->assertInertia(fn (Assert $page) => $page
                ->has('searchResults', 1)
                ->where('searchResults.0.id', $charlie->id)
                ->where('searchResults.0.status', 'request_sent')
            );

        // Search by email fragment.
        $this->actingAs($alice)
            ->get('/friends?search=bob@')
            ->assertInertia(fn (Assert $page) => $page
                ->has('searchResults', 1)
                ->where('searchResults.0.id', $bob->id)
            );
    }
}
