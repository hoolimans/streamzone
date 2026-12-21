<?php

namespace App\Modules\MovieNight\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\MovieNight\Events\RoomMessagePosted;
use App\Modules\MovieNight\Models\WatchRoom;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Posting chat messages inside a watch room. Anyone who can see the room
 * (host or active member) can chat; the room's message history is sent to the
 * room page by WatchRoomController@show.
 */
class RoomMessageController extends Controller
{
    public function store(Request $request, WatchRoom $watchRoom): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($user->can('view', $watchRoom), 404);
        abort_if($watchRoom->isEnded(), 409);

        // Trim first so a message made only of spaces fails the "required" rule.
        $request->merge(['body' => trim((string) $request->input('body'))]);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:500'],
        ]);

        $message = $watchRoom->messages()->create([
            'user_id' => $user->id,
            'body' => (string) $validated['body'],
        ]);

        $message->load('user:id,name');

        RoomMessagePosted::dispatch($message);

        return back();
    }
}
