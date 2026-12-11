<?php

namespace App\Enums;

/**
 * Whether the customer has kept the pass in their wallet.
 */
enum WalletStatus: string
{
    case NotSaved = 'not_saved';
    case Saved = 'saved';
    case Removed = 'removed';
}
