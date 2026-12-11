<?php

namespace App\Enums;

/**
 * The wallet app a customer's pass is meant for.
 */
enum Wallet: string
{
    case Google = 'google';
    case None = 'none';
}
