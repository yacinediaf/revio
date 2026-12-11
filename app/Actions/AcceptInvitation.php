<?php

namespace App\Actions;

use App\Models\Invitation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AcceptInvitation
{
    /**
     * Make the user a member of the invitation's business with the invited role,
     * and start working in it. Following the emailed link proves the user owns the address,
     * so their email counts as verified. An invitation that stopped being pending
     * meanwhile, such as one accepted by a concurrent request, is left alone.
     */
    public function accept(Invitation $invitation, User $user): void
    {
        $accepted = DB::transaction(function () use ($invitation, $user): bool {
            $invitation = Invitation::query()->lockForUpdate()->find($invitation->id);

            if ($invitation === null || ! $invitation->isPending()) {
                return false;
            }

            $invitation->business->memberships()->firstOrCreate(
                ['user_id' => $user->id],
                ['role' => $invitation->role],
            );

            $invitation->forceFill(['accepted_at' => now()])->save();

            if (! $user->hasVerifiedEmail()) {
                $user->markEmailAsVerified();
            }

            return true;
        });

        if ($accepted) {
            $user->switchBusiness($invitation->business);
        }
    }
}
