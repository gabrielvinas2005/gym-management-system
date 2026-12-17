<?php

declare(strict_types=1);

namespace App\Enums;

enum GymClassStatus: string
{
    case Scheduled = 'scheduled';
    case Cancelled = 'cancelled';
    case Completed = 'completed';
}
