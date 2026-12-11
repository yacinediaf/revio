<?php

namespace App\Policies;

use App\Models\Business;
use App\Models\User;

/**
 * The Owner manages the business; any member, Staff included, works at the counter.
 */
class BusinessPolicy
{
    /**
     * Determine whether the user can change the business's details.
     */
    public function update(User $user, Business $business): bool
    {
        return $user->ownsBusiness($business);
    }

    /**
     * Determine whether the user can invite, list and remove the business's staff.
     */
    public function manageStaff(User $user, Business $business): bool
    {
        return $user->ownsBusiness($business);
    }

    /**
     * Determine whether the user can create, list and edit the business's loyalty programs.
     */
    public function managePrograms(User $user, Business $business): bool
    {
        return $user->ownsBusiness($business);
    }

    /**
     * Determine whether the user can use the counter features: scan, look up, stamp and redeem.
     */
    public function useCounter(User $user, Business $business): bool
    {
        return $user->memberships()->where('business_id', $business->id)->exists();
    }
}
