<?php

namespace App\Policies;

use App\Models\Business;
use App\Models\User;

class BusinessPolicy
{
    /**
     * Determine whether the user can change the business's details.
     */
    public function update(User $user, Business $business): bool
    {
        return $user->ownsBusiness($business);
    }
}
