<?php

// What kind of room it is: party = opened for an official movie; personal = auto-created for a user's private upload.

namespace App\Modules\MovieNight\Enums;

enum RoomKind: string
{
    case Party = 'party';
    case Personal = 'personal';
}
