<?php

namespace App\Policies;

use App\Models\Invitation;
use App\Models\User;

class InvitationPolicy
{
    /**
     * Determine whether the user can accept the invitation: it is still pending and was sent to them.
     */
    public function accept(User $user, Invitation $invitation): bool
    {
        return $invitation->isPending()
            && mb_strtolower($user->email) === $invitation->email;
    }

    /**
     * Determine whether the user can revoke the invitation.
     */
    public function delete(User $user, Invitation $invitation): bool
    {
        return $user->can('manageStaff', $invitation->business);
    }
}
