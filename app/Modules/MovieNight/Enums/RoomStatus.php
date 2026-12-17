<?php

// The lifecycle of a watch room: waiting → playing → ended.

namespace App\Modules\MovieNight\Enums;

enum RoomStatus: string
{
    case Waiting = 'waiting';
    case Playing = 'playing';
    case Ended = 'ended';
}
