<?php

namespace App\Enum;

enum ShippingMethod: string
{
    case COLISSIMO_HOME = 'colissimo_home';
    case MONDIAL_RELAY = 'mondial_relay';
}