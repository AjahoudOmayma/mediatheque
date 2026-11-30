<?php

namespace App\Enum;

enum PenaltyReason: string
{
    case Late = 'late';
    case Lost = 'lost';
    case Damaged = 'damaged';
}