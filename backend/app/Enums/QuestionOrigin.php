<?php

namespace App\Enums;

enum QuestionOrigin: string
{
    case Manual = 'manual';
    case Import = 'import';
    case Ai = 'ai';
}
