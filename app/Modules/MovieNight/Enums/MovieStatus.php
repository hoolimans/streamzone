<?php

// The processing states a movie goes through: processing → ready (or failed).

namespace App\Modules\MovieNight\Enums;

enum MovieStatus: string
{
    case Processing = 'processing';
    case Ready = 'ready';
    case Failed = 'failed';
}
