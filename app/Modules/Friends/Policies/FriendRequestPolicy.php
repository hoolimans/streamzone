<?php

namespace App\Modules\Friends\Policies;

use App\Models\User;
use App\Modules\Friends\Enums\FriendRequestStatus;
use App\Modules\Friends\Models\FriendRequest;

class FriendRequestPolicy
{
    /**
     * Only the receiver of a pending request may accept it.
     */
    public function accept(User $user, FriendRequest $friendRequest): bool
    {
        return $friendRequest->receiver_id === $user->id
            && $friendRequest->status === FriendRequestStatus::Pending;
    }

    /**
     * Only the receiver of a pending request may decline it.
     */
    public function decline(User $user, FriendRequest $friendRequest): bool
    {
        return $friendRequest->receiver_id === $user->id
            && $friendRequest->status === FriendRequestStatus::Pending;
    }

    /**
     * Only the sender may cancel their own pending request.
     */
    public function cancel(User $user, FriendRequest $friendRequest): bool
    {
        return $friendRequest->sender_id === $user->id
            && $friendRequest->status === FriendRequestStatus::Pending;
    }
}
