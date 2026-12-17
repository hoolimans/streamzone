<?php

// Who can see a movie: public = official library; private = a user's invite-only upload.

namespace App\Modules\MovieNight\Enums;

enum MovieVisibility: string
{
    case Public = 'public';
    case Private = 'private';
}
