<?php

namespace App\Enum;

enum RefundType: string
{
    case FULL = 'FULL';
    case PARTIAL = 'PARTIAL';
    case FREE_AMOUNT = 'FREE_AMOUNT';
}