<?php

namespace App\Enums;

enum ScoringMethod: string
{
    case Binary = 'binary';
    case Weighted = 'weighted';
}
