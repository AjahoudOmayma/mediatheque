<?php

namespace App\Enum;

enum PenaltyStatus: string
{
    case Due = 'due';
    case Paid = 'paid';
    case Waived = 'waived';
}