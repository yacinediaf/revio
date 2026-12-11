<?php

namespace App\ProgramTypes;

use App\Enums\Locale;
use App\Models\Program;

/**
 * A stamp card: each visit earns a stamp, and a full card earns the reward.
 */
class StampsStrategy implements ProgramTypeStrategy
{
    /**
     * The stamps collected out of the stamps required, or "Reward ready" once the card is full.
     */
    public function progressText(Program $program, int $balance, Locale $locale): string
    {
        if ($this->isRewardReady($program, $balance)) {
            return __('Reward ready', locale: $locale->value);
        }

        return __(':balance / :total stamps', [
            'balance' => $balance,
            'total' => $program->stamps_required,
        ], $locale->value);
    }

    /**
     * Determine whether the customer has collected every stamp the card requires.
     */
    public function isRewardReady(Program $program, int $balance): bool
    {
        return $balance >= $program->stamps_required;
    }

    /**
     * Each visit earns one stamp.
     */
    public function earnedPerVisit(Program $program): int
    {
        return 1;
    }

    /**
     * The reward takes a full card's stamps, so any extra stamps carry over.
     */
    public function redemptionCost(Program $program): int
    {
        return $program->stamps_required;
    }
}
