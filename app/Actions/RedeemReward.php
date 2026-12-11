<?php

namespace App\Actions;

use App\Enums\LoyaltyEventType;
use App\Jobs\SyncEnrollmentPass;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RedeemReward
{
    /**
     * Give the customer their reward on behalf of the member of staff, taking the stamps it costs
     * off the card so that any extra stamps carry over, and update the pass. The card is locked
     * meanwhile, so that two quick taps cannot redeem one full card twice.
     *
     * @throws ValidationException when the card does not hold enough stamps for the reward
     */
    public function redeem(Enrollment $enrollment, User $actor): Enrollment
    {
        return DB::transaction(function () use ($enrollment, $actor): Enrollment {
            $enrollment = Enrollment::query()->with('program')->lockForUpdate()->findOrFail($enrollment->id);

            if (! $enrollment->isRewardReady()) {
                throw ValidationException::withMessages([
                    'redeem' => __('This card does not have enough stamps for the reward yet.'),
                ]);
            }

            $cost = $enrollment->program->stamps_required;

            $enrollment->forceFill(['stamps' => $enrollment->stamps - $cost])->save();

            $enrollment->events()->create([
                'user_id' => $actor->id,
                'type' => LoyaltyEventType::Redeem,
                'delta' => -$cost,
            ]);

            SyncEnrollmentPass::dispatch($enrollment);

            return $enrollment;
        });
    }
}
