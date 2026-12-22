<?php

namespace App\Enums;

enum ExamMode: string
{
    case Practice = 'practice';
    case Tryout = 'tryout';
    case Pressure = 'pressure';
}
