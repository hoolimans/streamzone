<?php

namespace App\Modules\Friends\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Friends\Enums\FriendRequestStatus;
use App\Modules\Friends\Models\FriendRequest;
use App\Modules\Friends\Models\Friendship;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The Friends page: your friends list, pending requests and a user search.
 * Everything here is delivered as Inertia props so the frontend team can
 * build the Friends UI against this shape.
 */
class FriendController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $friends = Friendship::query()
            ->where('user_id', $user->id)
            ->with('friend:id,name,email')
            ->latest()
            ->get()
            ->map(fn (Friendship $friendship): array => [
                'id' => $friendship->friend->id,
                'name' => $friendship->friend->name,
                'email' => $friendship->friend->email,
                'friends_since' => $friendship->created_at?->toIso8601String(),
            ])
            ->values()
            ->all();

        $incomingRequests = FriendRequest::query()
            ->where('receiver_id', $user->id)
            ->where('status', FriendRequestStatus::Pending)
            ->with('sender:id,name,email')
            ->latest()
            ->get()
            ->map(fn (FriendRequest $friendRequest): array => [
                'id' => $friendRequest->id,
                'user' => [
                    'id' => $friendRequest->sender->id,
                    'name' => $friendRequest->sender->name,
                    'email' => $friendRequest->sender->email,
                ],
                'created_at' => $friendRequest->created_at?->toIso8601String(),
            ])
            ->values()
            ->all();

        $outgoingRequests = FriendRequest::query()
            ->where('sender_id', $user->id)
            ->where('status', FriendRequestStatus::Pending)
            ->with('receiver:id,name,email')
            ->latest()
            ->get()
            ->map(fn (FriendRequest $friendRequest): array => [
                'id' => $friendRequest->id,
                'user' => [
                    'id' => $friendRequest->receiver->id,
                    'name' => $friendRequest->receiver->name,
                    'email' => $friendRequest->receiver->email,
                ],
                'created_at' => $friendRequest->created_at?->toIso8601String(),
            ])
            ->values()
            ->all();

        $search = trim((string) $request->query('search', ''));
        $searchResults = [];

        if ($search !== '') {
            // Find people by (partial) name or email — never yourself.
            $matches = User::query()
                ->whereKeyNot($user->id)
                ->where(function ($query) use ($search): void {
                    $query->whereLike('name', '%'.$search.'%', caseSensitive: false)
                        ->orWhereLike('email', '%'.$search.'%', caseSensitive: false);
                })
                ->orderBy('name')
                ->limit(20)
                ->get(['id', 'name', 'email']);

            $friendIds = Friendship::query()->where('user_id', $user->id)->pluck('friend_id')->all();
            $sentToIds = FriendRequest::query()
                ->where('sender_id', $user->id)
                ->where('status', FriendRequestStatus::Pending)
                ->pluck('receiver_id')
                ->all();
            $receivedFromIds = FriendRequest::query()
                ->where('receiver_id', $user->id)
                ->where('status', FriendRequestStatus::Pending)
                ->pluck('sender_id')
                ->all();

            foreach ($matches as $match) {
                $status = match (true) {
                    in_array($match->id, $friendIds, true) => 'friends',
                    in_array($match->id, $sentToIds, true) => 'request_sent',
                    in_array($match->id, $receivedFromIds, true) => 'request_received',
                    default => 'none',
                };

                $searchResults[] = [
                    'id' => $match->id,
                    'name' => $match->name,
                    'email' => $match->email,
                    'status' => $status,
                ];
            }
        }

        return Inertia::render('friends/Index', [
            'friends' => $friends,
            'incomingRequests' => $incomingRequests,
            'outgoingRequests' => $outgoingRequests,
            'search' => $search,
            'searchResults' => $searchResults,
        ]);
    }

    /**
     * Remove a friend (both directions of the friendship).
     */
    public function destroy(Request $request, User $friend): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless(Friendship::unlink($user->id, $friend->id), 404);

        Inertia::flash('toast', ['type' => 'success', 'message' => $friend->name.' has been removed from your friends.']);

        return back();
    }
}
