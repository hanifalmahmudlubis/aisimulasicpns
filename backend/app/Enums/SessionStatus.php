<?php

namespace App\Enums;

enum SessionStatus: string
{
    case InProgress = 'in_progress';
    case Paused = 'paused';
    case Finished = 'finished';
}
