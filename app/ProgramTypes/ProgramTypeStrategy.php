<?php

namespace App\ProgramTypes;

use App\Enums\Locale;
use App\Models\Program;

/**
 * What a program of a given type means for a customer's pass, given the customer's balance.
 */
interface ProgramTypeStrategy
{
    /**
     * The line the pass shows about the customer's progress, in the given locale.
     */
    public function progressText(Program $program, int $balance, Locale $locale): string;

    /**
     * Determine whether the balance is enough to claim the reward.
     */
    public function isRewardReady(Program $program, int $balance): bool;
}
