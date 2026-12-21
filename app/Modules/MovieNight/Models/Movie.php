<?php

// A movie — either an official library movie (owner_id = null) or a user's private upload. Maps to the `movies` table; Eloquent turns rows into Movie objects.

namespace App\Modules\MovieNight\Models;

use App\Models\User;
use App\Modules\MovieNight\Database\Factories\MovieFactory;
use App\Modules\MovieNight\Enums\MovieStatus;
use App\Modules\MovieNight\Enums\MovieVisibility;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $title
 * @property string $slug
 * @property string|null $synopsis
 * @property string|null $poster_path
 * @property int|null $duration_seconds
 * @property int|null $year
 * @property string|null $genre
 * @property string|null $video_path
 * @property MovieStatus $status
 * @property MovieVisibility $visibility
 * @property int|null $owner_id
 * @property int|null $uploaded_by
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User|null $owner
 * @property-read User|null $uploader
 */
#[Fillable([
    'title',
    'slug',
    'synopsis',
    'poster_path',
    'duration_seconds',
    'year',
    'genre',
    'video_path',
    'status',
    'visibility',
    'owner_id',
    'uploaded_by',
])]
class Movie extends Model
{
    /** @use HasFactory<MovieFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => MovieStatus::class,
            'visibility' => MovieVisibility::class,
            'duration_seconds' => 'integer',
            'year' => 'integer',
        ];
    }

    /**
     * Whenever a movie is deleted — from the admin panel (single or bulk delete),
     * a test, or anywhere else — also remove its stored files so we don't leave
     * orphaned videos and posters behind on disk.
     */
    protected static function booted(): void
    {
        static::deleting(function (Movie $movie): void {
            if ($movie->video_path !== null) {
                Storage::disk('local')->delete($movie->video_path);
            }

            if ($movie->poster_path !== null) {
                Storage::disk('public')->delete($movie->poster_path);
            }
        });
    }

    /**
     * The user who owns a personal upload. Null for official library movies.
     *
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * The user (admin or owner) who uploaded the movie.
     *
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * @return HasMany<WatchRoom, $this>
     */
    public function watchRooms(): HasMany
    {
        return $this->hasMany(WatchRoom::class);
    }

    public function isPublic(): bool
    {
        return $this->visibility === MovieVisibility::Public;
    }

    public function isPrivate(): bool
    {
        return $this->visibility === MovieVisibility::Private;
    }

    public function isReady(): bool
    {
        return $this->status === MovieStatus::Ready;
    }

    protected static function newFactory(): MovieFactory
    {
        return MovieFactory::new();
    }

    /**
     * Build a unique, URL-friendly slug for a movie title.
     */
    public static function generateSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'movie';

        do {
            $slug = $base.'-'.Str::lower(Str::random(6));
        } while (static::query()->where('slug', $slug)->exists());

        return $slug;
    }

    /**
     * Movies that belong to the public MovieNight library.
     *
     * @param  Builder<Movie>  $query
     * @return Builder<Movie>
     */
    public function scopePublicLibrary(Builder $query): Builder
    {
        return $query
            ->where('visibility', MovieVisibility::Public)
            ->where('status', MovieStatus::Ready);
    }
}
