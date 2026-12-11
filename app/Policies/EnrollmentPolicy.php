<?php

namespace App\Policies;

use App\Models\Enrollment;
use App\Models\User;

/**
 * Any member of the business, Staff included, stamps and redeems cards of the programs still running.
 */
class EnrollmentPolicy
{
    /**
     * Determine whether the user can give the card a stamp.
     */
    public function stamp(User $user, Enrollment $enrollment): bool
    {
        return $this->canUseAtCounter($user, $enrollment);
    }

    /**
     * Determine whether the user can redeem the card's reward.
     */
    public function redeem(User $user, Enrollment $enrollment): bool
    {
        return $this->canUseAtCounter($user, $enrollment);
    }

    /**
     * Determine whether the user works at the card's business and its program is still running.
     */
    private function canUseAtCounter(User $user, Enrollment $enrollment): bool
    {
        return ! $enrollment->program->isArchived()
            && $user->can('useCounter', $enrollment->program->business);
    }
}
