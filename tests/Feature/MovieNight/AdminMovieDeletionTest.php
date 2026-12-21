<?php

namespace Tests\Feature\MovieNight;

use App\Models\Admin;
use App\Modules\MovieNight\Filament\Resources\Movies\Pages\EditMovie;
use App\Modules\MovieNight\Filament\Resources\Movies\Pages\ListMovies;
use App\Modules\MovieNight\Models\Movie;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AdminMovieDeletionTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Admin
    {
        return Admin::query()->create([
            'name' => 'Test Admin',
            'email' => 'admin@example.test',
            'password' => 'password',
        ]);
    }

    public function test_deleting_a_movie_from_the_edit_page_removes_its_files(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $movie = Movie::factory()->create([
            'video_path' => 'movies/official/clip.mp4',
            'poster_path' => 'posters/poster.jpg',
        ]);
        Storage::disk('local')->put($movie->video_path, 'video-bytes');
        Storage::disk('public')->put($movie->poster_path, 'poster-bytes');

        $this->actingAs($this->admin(), 'admin');

        Livewire::test(EditMovie::class, ['record' => $movie->getRouteKey()])
            ->callAction(DeleteAction::class);

        $this->assertDatabaseMissing('movies', ['id' => $movie->id]);
        Storage::disk('local')->assertMissing('movies/official/clip.mp4');
        Storage::disk('public')->assertMissing('posters/poster.jpg');
    }

    public function test_bulk_deleting_movies_removes_their_files(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $first = Movie::factory()->create([
            'video_path' => 'movies/official/first.mp4',
            'poster_path' => 'posters/first.jpg',
        ]);
        $second = Movie::factory()->create([
            'video_path' => 'movies/official/second.mp4',
            'poster_path' => null,
        ]);
        Storage::disk('local')->put($first->video_path, 'a');
        Storage::disk('public')->put($first->poster_path, 'b');
        Storage::disk('local')->put($second->video_path, 'c');

        $this->actingAs($this->admin(), 'admin');

        Livewire::test(ListMovies::class)
            ->callTableBulkAction(DeleteBulkAction::class, [$first, $second]);

        $this->assertDatabaseMissing('movies', ['id' => $first->id]);
        $this->assertDatabaseMissing('movies', ['id' => $second->id]);
        Storage::disk('local')->assertMissing('movies/official/first.mp4');
        Storage::disk('local')->assertMissing('movies/official/second.mp4');
        Storage::disk('public')->assertMissing('posters/first.jpg');
    }

    public function test_deleting_a_movie_survives_missing_files_or_empty_paths(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $movie = Movie::factory()->create([
            'video_path' => 'movies/official/already-gone.mp4',
            'poster_path' => null,
        ]);

        $movie->delete();

        $this->assertDatabaseMissing('movies', ['id' => $movie->id]);
    }
}
