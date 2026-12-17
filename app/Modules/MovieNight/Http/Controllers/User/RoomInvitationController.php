<?php

// Handles GET /invitations/{token}: adds the logged-in user to the room as a member and sends them to the room page.

namespace App\Modules\MovieNight\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\MovieNight\Enums\RoomRole;
use App\Modules\MovieNight\Models\RoomInvitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RoomInvitationController extends Controller
{
    /**
     * Accept a room invitation: join the room and land straight in it.
     */
    public function accept(Request $request, string $token): RedirectResponse
    {
        $invitation = RoomInvitation::query()
            ->where('token', $token)
            ->firstOrFail();

        abort_if($invitation->isExpired(), 410);

        /** @var User $user */
        $user = $request->user();
        $room = $invitation->room;

        DB::transaction(function () use ($invitation, $room, $user): void {
            if (! $invitation->isAccepted()) {
                $invitation->forceFill([
                    'accepted_at' => now(),
                    'invitee_id' => $user->id,
                ])->save();
            }

            $member = $room->members()->firstOrNew(['user_id' => $user->id]);

            $member->role = $room->isHostedBy($user) ? RoomRole::Host : RoomRole::Guest;
            $member->joined_at ??= now();
            $member->left_at = null;
            $member->last_seen_at = now();
            $member->save();
        });

        return to_route('rooms.show', $room);
    }
}
