<?php

namespace App\Enum;

enum CopyStatus: string
{
    case Available = 'available';
    case OnLoan = 'on_loan';
    case OnHold = 'on_hold';
    case InTransit = 'in_transit';
    case Lost = 'lost';
    case Damaged = 'damaged';
}