<?php

namespace App\Modules\Friends\Enums;

/**
 * The three states a friend request can be in.
 */
enum FriendRequestStatus: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case Declined = 'declined';
}
