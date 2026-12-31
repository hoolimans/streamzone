<?php

// The watch room: start a room for a movie, show the room page with its props, save host playback state, and end the session.

namespace App\Modules\MovieNight\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\MovieNight\Actions\OpenWatchRoom;
use App\Modules\MovieNight\Enums\RoomKind;
use App\Modules\MovieNight\Enums\RoomStatus;
use App\Modules\MovieNight\Events\PlaybackChanged;
use App\Modules\MovieNight\Events\RoomEnded;
use App\Modules\MovieNight\Jobs\PurgePersonalRoom;
use App\Modules\MovieNight\Models\Movie;
use App\Modules\MovieNight\Models\RoomInvitation;
use App\Modules\MovieNight\Models\RoomMember;
use App\Modules\MovieNight\Models\RoomMessage;
use App\Modules\MovieNight\Models\WatchRoom;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class WatchRoomController extends Controller
{
    /**
     * Open a new party room for an official library movie.
     */
    public function store(Request $request, Movie $movie, OpenWatchRoom $openWatchRoom): RedirectResponse
    {
        Gate::authorize('create', WatchRoom::class);

        /** @var User $user */
        $user = $request->user();

        abort_unless($user->can('view', $movie), 404);
        abort_unless($movie->isPublic() && $movie->isReady(), 404);

        $room = $openWatchRoom($movie, $user, RoomKind::Party);

        return to_route('rooms.show', $room);
    }

    /**
     * The watch room: player shell, member list and invite link.
     */
    public function show(Request $request, WatchRoom $watchRoom): Response
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($user->can('view', $watchRoom), 404);

        // Opening the room counts as "being here". The hourly sweeper uses
        // last_seen_at to spot personal rooms nobody has visited for 30+ min.
        $watchRoom->members()->where('user_id', $user->id)->update(['last_seen_at' => now()]);

        $watchRoom->load(['movie', 'host:id,name']);

        // Latest 50 chat messages for this room, oldest first so the UI can
        // simply append new live messages at the bottom.
        $messages = $watchRoom->messages()
            ->with('user:id,name')
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->reverse()
            ->values()
            ->map(fn (RoomMessage $message): array => [
                'id' => $message->id,
                'body' => $message->body,
                'user' => [
                    'id' => $message->user->id,
                    'name' => $message->user->name,
                ],
                'created_at' => $message->created_at?->toIso8601String(),
            ])
            ->all();

        $members = $watchRoom->members()
            ->with('user:id,name')
            ->whereNull('left_at')
            ->orderByDesc('role')
            ->get();

        $invitation = $watchRoom->invitations()
            ->whereNull('accepted_at')
            ->where(function ($query): void {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->latest()
            ->first();

        return Inertia::render('movienight/Room', [
            'room' => [
                'code' => $watchRoom->code,
                'name' => $watchRoom->name,
                'kind' => $watchRoom->kind->value,
                'status' => $watchRoom->status->value,
                'is_playing' => $watchRoom->is_playing,
                'position_seconds' => $watchRoom->position_seconds,
                'state_updated_at' => $watchRoom->state_updated_at?->toIso8601String(),
                'host' => [
                    'id' => $watchRoom->host->id,
                    'name' => $watchRoom->host->name,
                ],
            ],
            'movie' => [
                'id' => $watchRoom->movie->id,
                'title' => $watchRoom->movie->title,
                'slug' => $watchRoom->movie->slug,
                'synopsis' => $watchRoom->movie->synopsis,
                'poster_path' => $watchRoom->movie->poster_path,
                'duration_seconds' => $watchRoom->movie->duration_seconds,
            ],
            'members' => $members->map(fn (RoomMember $member): array => [
                'id' => $member->user->id,
                'name' => $member->user->name,
                'role' => $member->role->value,
            ])->values()->all(),
            'isHost' => $user->can('control', $watchRoom),
            'shareUrl' => $invitation instanceof RoomInvitation
                ? route('invitations.accept', $invitation->token)
                : null,
            'streamUrl' => $watchRoom->movie->video_path !== null
                ? route('rooms.stream', ['watchRoom' => $watchRoom->code])
                : null,
            'messages' => $messages,
        ]);
    }

    /**
     * Host-only playback updates. The authoritative room state is stored in
     * Postgres; broadcasting it over Reverb lands in Phase 4.
     */
    public function playback(Request $request, WatchRoom $watchRoom): RedirectResponse
    {
        Gate::authorize('control', $watchRoom);

        abort_if($watchRoom->isEnded(), 409);

        $validated = $request->validate([
            'action' => ['required', 'string', 'in:play,pause,seek'],
            'position' => ['required', 'numeric', 'min:0'],
        ]);

        $action = (string) $validated['action'];

        $watchRoom->position_seconds = (float) $validated['position'];
        $watchRoom->state_updated_at = now();

        if ($action === 'play') {
            $watchRoom->is_playing = true;
            $watchRoom->status = RoomStatus::Playing;
        } elseif ($action === 'pause') {
            $watchRoom->is_playing = false;
        }

        $watchRoom->save();

        // Tell every other person in the room what the host just did.
        PlaybackChanged::dispatch($watchRoom, $action);

        return back();
    }

    /**
     * End the session. If it's a personal room, its upload and everything
     * attached to it is queued for cleanup straight away.
     */
    public function end(WatchRoom $watchRoom): RedirectResponse
    {
        Gate::authorize('end', $watchRoom);

        $watchRoom->forceFill([
            'status' => RoomStatus::Ended,
            'is_playing' => false,
            'ended_at' => now(),
            'state_updated_at' => now(),
        ])->save();

        // Everyone's player should stop and show the "session ended" state.
        RoomEnded::dispatch($watchRoom);

        if ($watchRoom->isPersonal()) {
            PurgePersonalRoom::dispatch($watchRoom->id);
        }

        return to_route('movies.index');
    }
}
