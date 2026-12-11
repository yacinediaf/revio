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

    /**
     * What a visit adds to the customer's balance.
     */
    public function earnedPerVisit(Program $program): int;

    /**
     * What claiming the reward takes off the customer's balance.
     */
    public function redemptionCost(Program $program): int;
}
