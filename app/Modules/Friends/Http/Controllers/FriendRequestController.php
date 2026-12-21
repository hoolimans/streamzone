<?php

namespace App\Modules\Friends\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Friends\Enums\FriendRequestStatus;
use App\Modules\Friends\Models\FriendRequest;
use App\Modules\Friends\Models\Friendship;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Sending and answering friend requests.
 *
 * Flow: send (pending) -> receiver accepts (friendship created) or declines.
 * The sender can cancel a pending request at any time.
 */
class FriendRequestController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        /** @var User $target */
        $target = User::query()->findOrFail((int) $validated['user_id']);

        if ($target->id === $user->id) {
            throw ValidationException::withMessages([
                'user_id' => 'You cannot add yourself as a friend.',
            ]);
        }

        if (Friendship::areFriends($user->id, $target->id)) {
            throw ValidationException::withMessages([
                'user_id' => 'You are already friends with '.$target->name.'.',
            ]);
        }

        // They already asked us? Then this is just us saying yes — accept it.
        $incoming = FriendRequest::query()
            ->where('sender_id', $target->id)
            ->where('receiver_id', $user->id)
            ->where('status', FriendRequestStatus::Pending)
            ->first();

        if ($incoming !== null) {
            DB::transaction(function () use ($incoming): void {
                $incoming->forceFill([
                    'status' => FriendRequestStatus::Accepted,
                    'responded_at' => now(),
                ])->save();

                Friendship::link($incoming->sender_id, $incoming->receiver_id);
            });

            Inertia::flash('toast', ['type' => 'success', 'message' => 'You and '.$target->name.' are now friends!']);

            return back();
        }

        $existing = FriendRequest::query()
            ->where('sender_id', $user->id)
            ->where('receiver_id', $target->id)
            ->first();

        if ($existing !== null && $existing->status === FriendRequestStatus::Pending) {
            throw ValidationException::withMessages([
                'user_id' => 'You already have a pending request to '.$target->name.'.',
            ]);
        }

        if ($existing !== null) {
            // It was declined before — let them try again.
            $existing->forceFill([
                'status' => FriendRequestStatus::Pending,
                'responded_at' => null,
            ])->save();
        } else {
            FriendRequest::query()->create([
                'sender_id' => $user->id,
                'receiver_id' => $target->id,
                'status' => FriendRequestStatus::Pending,
            ]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Friend request sent to '.$target->name.'.']);

        return back();
    }

    public function accept(FriendRequest $friendRequest): RedirectResponse
    {
        Gate::authorize('accept', $friendRequest);

        DB::transaction(function () use ($friendRequest): void {
            $friendRequest->forceFill([
                'status' => FriendRequestStatus::Accepted,
                'responded_at' => now(),
            ])->save();

            Friendship::link($friendRequest->sender_id, $friendRequest->receiver_id);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Friend request accepted.']);

        return back();
    }

    public function decline(FriendRequest $friendRequest): RedirectResponse
    {
        Gate::authorize('decline', $friendRequest);

        $friendRequest->forceFill([
            'status' => FriendRequestStatus::Declined,
            'responded_at' => now(),
        ])->save();

        return back();
    }

    public function cancel(FriendRequest $friendRequest): RedirectResponse
    {
        Gate::authorize('cancel', $friendRequest);

        $friendRequest->delete();

        return back();
    }
}
