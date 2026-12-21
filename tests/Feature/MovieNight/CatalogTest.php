<?php

namespace Tests\Feature\MovieNight;

use App\Models\User;
use App\Modules\MovieNight\Enums\MovieVisibility;
use App\Modules\MovieNight\Models\Movie;
use App\Modules\MovieNight\Models\RoomMember;
use App\Modules\MovieNight\Models\WatchRoom;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_from_the_catalog_to_login(): void
    {
        $this->get('/movies')->assertRedirect('/login');
        $this->get('/movies/upload')->assertRedirect('/login');
    }

    public function test_catalog_lists_only_public_ready_movies(): void
    {
        $user = User::factory()->create();

        Movie::factory()->create(['title' => 'Visible Movie', 'slug' => 'visible-movie']);
        Movie::factory()->processing()->create();
        Movie::factory()->create(['visibility' => MovieVisibility::Private, 'owner_id' => $user->id]);

        $this->actingAs($user)
            ->get('/movies')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('movienight/Index')
                ->has('movies.data', 1)
                ->where('movies.data.0.slug', 'visible-movie')
                ->where('movies.data.0.preview_url', route('movies.preview', ['movie' => 'visible-movie']))
            );
    }

    public function test_a_public_movie_detail_page_is_visible_and_can_be_started(): void
    {
        $user = User::factory()->create();
        $movie = Movie::factory()->create(['slug' => 'movie-night']);

        $this->actingAs($user)
            ->get('/movies/movie-night')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('movienight/Show')
                ->where('movie.slug', 'movie-night')
                ->where('movie.visibility', 'public')
                ->where('can.startRoom', true)
            );
    }

    public function test_private_movies_return_404_to_strangers_but_are_visible_to_their_owner(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $movie = Movie::factory()->personal($owner)->create(['slug' => 'secret-clip']);

        $this->actingAs($stranger)->get('/movies/secret-clip')->assertNotFound();
        $this->actingAs($owner)->get('/movies/secret-clip')->assertOk();
    }

    public function test_active_room_members_can_view_a_private_movie_but_former_members_cannot(): void
    {
        $owner = User::factory()->create();
        $movie = Movie::factory()->personal($owner)->create(['slug' => 'secret-clip']);
        $room = WatchRoom::factory()->personal()->create([
            'movie_id' => $movie->id,
            'host_id' => $owner->id,
        ]);

        $activeMember = User::factory()->create();
        RoomMember::factory()->create(['room_id' => $room->id, 'user_id' => $activeMember->id]);

        $formerMember = User::factory()->create();
        RoomMember::factory()->left()->create(['room_id' => $room->id, 'user_id' => $formerMember->id]);

        $this->actingAs($activeMember)->get('/movies/secret-clip')->assertOk();
        $this->actingAs($formerMember)->get('/movies/secret-clip')->assertNotFound();
    }

    public function test_unknown_movies_return_404(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/movies/does-not-exist')->assertNotFound();
    }
}
