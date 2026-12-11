<?php

namespace App\Actions;

use App\Enums\LoyaltyEventType;
use App\Jobs\SyncEnrollmentPass;
use App\Models\Enrollment;
use App\Models\User;
use Carbon\CarbonInterval;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AddStamp
{
    /**
     * Give the card a stamp for the customer's visit, on behalf of the member of staff, and update
     * the pass. A card stamped less than the program's cooldown ago is refused, so that one visit
     * earns one stamp; the card is locked meanwhile, so two quick taps cannot both get through.
     *
     * @throws ValidationException when the cooldown is not over yet
     */
    public function add(Enrollment $enrollment, User $actor): Enrollment
    {
        return DB::transaction(function () use ($enrollment, $actor): Enrollment {
            $enrollment = Enrollment::query()->with('program')->lockForUpdate()->findOrFail($enrollment->id);
            $availableAt = $enrollment->nextStampAvailableAt();

            if ($availableAt !== null) {
                throw ValidationException::withMessages([
                    'stamp' => __('This card was stamped recently. It can be stamped again in :time.', [
                        'time' => CarbonInterval::minutes((int) ceil(now()->diffInSeconds($availableAt) / 60))
                            ->cascade()
                            ->locale(app()->getLocale())
                            ->forHumans(),
                    ]),
                ]);
            }

            $enrollment->forceFill([
                'stamps' => $enrollment->stamps + 1,
                'last_stamped_at' => now(),
            ])->save();

            $enrollment->events()->create([
                'user_id' => $actor->id,
                'type' => LoyaltyEventType::Stamp,
                'delta' => 1,
            ]);

            SyncEnrollmentPass::dispatch($enrollment);

            return $enrollment;
        });
    }
}
