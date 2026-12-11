<?php

namespace App\Policies;

use App\Enums\MembershipRole;
use App\Models\Membership;
use App\Models\User;

class MembershipPolicy
{
    /**
     * Determine whether the user can remove the member from the business: only the owner
     * removes staff, and the owner's own membership cannot be removed.
     */
    public function delete(User $user, Membership $membership): bool
    {
        return $membership->role === MembershipRole::Staff
            && $user->can('manageStaff', $membership->business);
    }
}
