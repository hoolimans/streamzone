<?php

// The MovieNight catalog for users: list official movies, show one movie, show the upload form, and store a personal upload.

namespace App\Modules\MovieNight\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\MovieNight\Actions\StartPersonalMovieNight;
use App\Modules\MovieNight\Models\Movie;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class MovieController extends Controller
{
    /**
     * The public MovieNight library (official, ready-to-watch movies only).
     */
    public function index(): Response
    {
        $movies = Movie::query()
            ->publicLibrary()
            ->latest()
            ->paginate(12)
            ->through(fn (Movie $movie): array => [
                'id' => $movie->id,
                'title' => $movie->title,
                'slug' => $movie->slug,
                'synopsis' => $movie->synopsis,
                'poster_path' => $movie->poster_path,
                'duration_seconds' => $movie->duration_seconds,
                'year' => $movie->year,
                'genre' => $movie->genre,
                'preview_url' => $movie->video_path !== null
                    ? route('movies.preview', ['movie' => $movie->slug])
                    : null,
            ]);

        return Inertia::render('movienight/Index', [
            'movies' => $movies,
        ]);
    }

    /**
     * Form for a user's personal, ephemeral upload.
     */
    public function create(): Response
    {
        Gate::authorize('create', Movie::class);

        return Inertia::render('movienight/Upload');
    }

    /**
     * Movie detail page. Private uploads return 404 to anyone who isn't
     * allowed to see them, so their existence is never revealed.
     */
    public function show(Request $request, Movie $movie): Response
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($user->can('view', $movie), 404);

        $movie->loadMissing('owner:id,name');

        return Inertia::render('movienight/Show', [
            'movie' => [
                'id' => $movie->id,
                'title' => $movie->title,
                'slug' => $movie->slug,
                'synopsis' => $movie->synopsis,
                'poster_path' => $movie->poster_path,
                'duration_seconds' => $movie->duration_seconds,
                'year' => $movie->year,
                'genre' => $movie->genre,
                'status' => $movie->status->value,
                'visibility' => $movie->visibility->value,
                'preview_url' => $movie->video_path !== null
                    ? route('movies.preview', ['movie' => $movie->slug])
                    : null,
                'owner' => $movie->owner !== null
                    ? ['id' => $movie->owner->id, 'name' => $movie->owner->name]
                    : null,
            ],
            'can' => [
                'startRoom' => $movie->isPublic() && $movie->isReady(),
                'update' => $user->can('update', $movie),
                'delete' => $user->can('delete', $movie),
            ],
        ]);
    }

    /**
     * Store a user's personal upload and open its private MovieNight room.
     */
    public function store(Request $request, StartPersonalMovieNight $startPersonalMovieNight): RedirectResponse
    {
        Gate::authorize('create', Movie::class);

        $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'rights' => ['accepted'],
            'video' => ['required', 'file', 'mimetypes:video/mp4,video/quicktime', 'max:2097152'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $title = $request->string('title')->trim()->toString();
        $video = $request->file('video');

        abort_unless($video instanceof UploadedFile, 422);

        $path = $video->store('movies/private/'.$user->id, 'local');

        abort_if($path === false, 500);

        $room = $startPersonalMovieNight($user, $title, $path);

        return to_route('rooms.show', $room);
    }
}
