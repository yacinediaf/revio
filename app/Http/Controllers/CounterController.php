<?php

namespace App\Http\Controllers;

use App\Actions\AddStamp;
use App\Actions\RedeemReward;
use App\Enums\Locale;
use App\Http\Requests\CounterLookupRequest;
use App\Models\Customer;
use App\Models\Enrollment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CounterController extends Controller
{
    /**
     * Show the counter, where staff look a customer up by the exact phone number they give
     * and stamp or redeem their cards. Nothing is listed until a number is typed.
     */
    public function show(CounterLookupRequest $request): Response
    {
        $business = $request->user()->currentBusiness();

        Gate::authorize('useCounter', $business);

        $phoneNumber = $request->phoneNumber();

        $customer = $phoneNumber === null ? null : $business->customers()
            ->where('phone', $phoneNumber)
            ->with(['enrollments' => fn ($query) => $query->oldest('id')->with('program')])
            ->first();

        return Inertia::render('counter/show', [
            'phone' => $request->typedPhone(),
            'customer' => $customer === null ? null : $this->customerSummary($customer),
        ]);
    }

    /**
     * Give the card a stamp for the customer's visit.
     */
    public function stamp(Request $request, Enrollment $enrollment, AddStamp $addStamp): RedirectResponse
    {
        $this->ensureEnrollmentOfCurrentBusiness($request, $enrollment);

        Gate::authorize('stamp', $enrollment);

        $addStamp->add($enrollment, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Stamp added.')]);

        return back();
    }

    /**
     * Give the customer the reward of their full card.
     */
    public function redeem(Request $request, Enrollment $enrollment, RedeemReward $redeemReward): RedirectResponse
    {
        $this->ensureEnrollmentOfCurrentBusiness($request, $enrollment);

        Gate::authorize('redeem', $enrollment);

        $redeemReward->redeem($enrollment, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Reward redeemed.')]);

        return back();
    }

    /**
     * Treat a card of another business as missing, as the counter works in the current business.
     */
    private function ensureEnrollmentOfCurrentBusiness(Request $request, Enrollment $enrollment): void
    {
        abort_unless($enrollment->program->business_id === $request->user()->currentBusiness()?->id, 404);
    }

    /**
     * The customer and their cards, as the counter shows them in the active locale.
     *
     * @return array{full_name: string, phone: string, enrollments: array<int, array{id: int, program_name: string, stamps: int, stamps_required: int, progress: string, reward_ready: bool, archived: bool, next_stamp_at: string|null}>}
     */
    private function customerSummary(Customer $customer): array
    {
        $locale = Locale::current();

        return [
            'full_name' => $customer->full_name,
            'phone' => $customer->phone,
            'enrollments' => $customer->enrollments
                ->map(fn (Enrollment $enrollment): array => [
                    'id' => $enrollment->id,
                    'program_name' => $enrollment->program->nameIn($locale),
                    'stamps' => $enrollment->stamps,
                    'stamps_required' => $enrollment->program->stamps_required,
                    'progress' => $enrollment->progressText($locale),
                    'reward_ready' => $enrollment->isRewardReady(),
                    'archived' => $enrollment->program->isArchived(),
                    'next_stamp_at' => $enrollment->nextStampAvailableAt()?->toIso8601String(),
                ])
                ->all(),
        ];
    }
}
