<?php

namespace App\Policies;

use App\Models\Program;
use App\Models\User;

class ProgramPolicy
{
    /**
     * Determine whether the user can edit the program and print its QR code and poster.
     */
    public function update(User $user, Program $program): bool
    {
        return $user->can('managePrograms', $program->business);
    }
}
