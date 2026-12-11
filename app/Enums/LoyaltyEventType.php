<?php

namespace App\Enums;

/**
 * What happened to a customer's card at the counter.
 */
enum LoyaltyEventType: string
{
    case Stamp = 'stamp';
    case Redeem = 'redeem';
}
