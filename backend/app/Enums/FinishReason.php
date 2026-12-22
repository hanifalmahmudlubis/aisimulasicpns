<?php

namespace App\Enums;

enum FinishReason: string
{
    case Submitted = 'submitted';
    case Timeout = 'timeout';
    case Admin = 'admin';
}
