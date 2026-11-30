<?php

namespace App\Enum;

enum MemberStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
    case Expired = 'expired';
}