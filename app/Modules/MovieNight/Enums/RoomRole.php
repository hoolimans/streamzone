<?php

// A member's role in a room: host (controls playback) or guest (watches along).

namespace App\Modules\MovieNight\Enums;

enum RoomRole: string
{
    case Host = 'host';
    case Guest = 'guest';
}
