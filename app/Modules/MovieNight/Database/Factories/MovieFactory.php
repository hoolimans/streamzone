<?php

namespace App\Modules\MovieNight\Database\Factories;

use App\Models\User;
use App\Modules\MovieNight\Enums\MovieStatus;
use App\Modules\MovieNight\Enums\MovieVisibility;
use App\Modules\MovieNight\Models\Movie;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Movie>
 */
class MovieFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<Movie>
     */
    protected $model = Movie::class;

    /**
     * Define the model's default state: an official, ready-to-watch library movie.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $words = fake()->unique()->words(3, true);
        $title = Str::title(is_array($words) ? implode(' ', $words) : $words);

        return [
            'title' => $title,
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(6)),
            'synopsis' => fake()->paragraph(),
            'poster_path' => null,
            'duration_seconds' => fake()->numberBetween(5400, 9600),
            'year' => fake()->numberBetween(1990, 2026),
            'genre' => fake()->randomElement(['Action', 'Comedy', 'Drama', 'Documentary', 'Sci-Fi']),
            'video_path' => 'movies/official/sample.mp4',
            'status' => MovieStatus::Ready,
            'visibility' => MovieVisibility::Public,
            'owner_id' => null,
            'uploaded_by' => null,
        ];
    }

    /**
     * An official movie from the public library.
     */
    public function official(): static
    {
        return $this->state(fn (array $attributes) => [
            'visibility' => MovieVisibility::Public,
            'owner_id' => null,
        ]);
    }

    /**
     * A user's private, personal upload.
     */
    public function personal(User $owner): static
    {
        return $this->state(fn (array $attributes) => [
            'visibility' => MovieVisibility::Private,
            'owner_id' => $owner->id,
            'uploaded_by' => $owner->id,
            'video_path' => 'movies/private/'.$owner->id.'/sample.mp4',
        ]);
    }

    /**
     * A movie that has not finished processing yet.
     */
    public function processing(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => MovieStatus::Processing,
            'video_path' => null,
        ]);
    }

    /**
     * A movie whose processing failed.
     */
    public function failed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => MovieStatus::Failed,
        ]);
    }
}
