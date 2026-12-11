<?php

namespace App\Actions;

use App\Enums\Locale;
use App\Enums\Wallet;
use App\Models\Customer;
use App\Models\Enrollment;
use App\Models\Program;
use Illuminate\Support\Facades\DB;

class JoinProgram
{
    /**
     * Give the customer with this phone a card for the program, registering them at the business
     * on their first join. A returning customer gets their existing card back only when the name
     * matches the one they registered with; otherwise nothing changes and null is returned, so
     * that a stranger who knows the number cannot take the card.
     */
    public function join(Program $program, string $fullName, string $phone, Locale $locale, Wallet $wallet): ?Enrollment
    {
        return DB::transaction(function () use ($program, $fullName, $phone, $locale, $wallet): ?Enrollment {
            $customer = $program->business->customers()->firstOrCreate(['phone' => $phone], [
                'full_name' => $fullName,
                'locale' => $locale,
                'consented_at' => now(),
            ]);

            if (! $customer->wasRecentlyCreated && ! $customer->hasName($fullName)) {
                return null;
            }

            return $this->enrollmentOf($customer, $program, $wallet);
        });
    }

    /**
     * The customer's card for the program, created if they have none yet. Joining again from
     * an Android phone marks an existing card for Google Wallet.
     */
    private function enrollmentOf(Customer $customer, Program $program, Wallet $wallet): Enrollment
    {
        $enrollment = $customer->enrollments()->firstOrCreate(
            ['program_id' => $program->id],
            ['wallet' => $wallet],
        );

        if ($wallet === Wallet::Google && $enrollment->wallet !== Wallet::Google) {
            $enrollment->update(['wallet' => $wallet]);
        }

        return $enrollment;
    }
}
