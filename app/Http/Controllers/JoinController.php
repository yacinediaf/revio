<?php

namespace App\Http\Controllers;

use App\Actions\JoinProgram;
use App\Enums\JoinDevice;
use App\Enums\Locale;
use App\Http\Requests\JoinRequest;
use App\Models\Enrollment;
use App\Models\Program;
use App\Support\QrCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class JoinController extends Controller
{
    /**
     * The session key holding, per program id, the id of the card the visitor got by joining.
     */
    public const string SESSION_KEY = 'joined_enrollments';

    /**
     * Show the public page where a customer joins the program. Desktop visitors are shown
     * the join QR instead, so that the card ends up on their phone.
     */
    public function show(Request $request, Program $program): Response
    {
        if ($program->isArchived()) {
            return $this->closed($program);
        }

        if (JoinDevice::fromRequest($request) === JoinDevice::Desktop) {
            return Inertia::render('join/desktop', [
                'program' => $this->programSummary($program),
                'qrCode' => QrCode::inlineSvg($program->joinUrl()),
            ]);
        }

        return Inertia::render('join/show', [
            'program' => $this->programSummary($program),
        ]);
    }

    /**
     * Register the visitor for the program, or give a returning customer their card back.
     */
    public function store(JoinRequest $request, Program $program, JoinProgram $joinProgram): RedirectResponse
    {
        if ($program->isArchived()) {
            return to_route('join.show', $program);
        }

        $enrollment = $joinProgram->join(
            $program,
            $request->fullName(),
            $request->phoneNumber(),
            Locale::current(),
            JoinDevice::fromRequest($request)->wallet(),
        );

        if ($enrollment === null) {
            return back()->withErrors([
                'phone' => __('This phone number is already registered under another name. Please ask a member of staff for help.'),
            ]);
        }

        $request->session()->put($this->joinedEnrollmentSessionKey($program), $enrollment->id);

        return to_route('join.card', $program);
    }

    /**
     * Show the card the visitor got by joining the program.
     */
    public function card(Request $request, Program $program): Response|RedirectResponse
    {
        $enrollment = $program->enrollments()
            ->with('customer')
            ->whereKey($request->session()->get($this->joinedEnrollmentSessionKey($program)))
            ->first();

        if ($enrollment === null) {
            return to_route('join.show', $program);
        }

        return Inertia::render('join/joined', [
            'program' => $this->programSummary($program),
            'card' => $this->cardSummary($program, $enrollment),
        ]);
    }

    /**
     * The page telling visitors that the program no longer accepts customers.
     */
    private function closed(Program $program): Response
    {
        return Inertia::render('join/closed', [
            'program' => $this->programSummary($program),
        ]);
    }

    /**
     * The branding of the program a join page shows, in the active locale.
     *
     * @return array{slug: string, business_name: string, logo_url: string|null, name: string, reward_text: string, background_color: string, stamps_required: int}
     */
    private function programSummary(Program $program): array
    {
        $locale = Locale::current();

        return [
            'slug' => $program->slug,
            'business_name' => $program->business->name,
            'logo_url' => $program->logo_url,
            'name' => $program->nameIn($locale),
            'reward_text' => $program->rewardTextIn($locale),
            'background_color' => $program->background_color,
            'stamps_required' => $program->stamps_required,
        ];
    }

    /**
     * The details of a customer's card the page after joining shows, in the active locale.
     *
     * @return array{customer_name: string, stamps: int, progress: string, wallet: string}
     */
    private function cardSummary(Program $program, Enrollment $enrollment): array
    {
        return [
            'customer_name' => $enrollment->customer->full_name,
            'stamps' => $enrollment->stamps,
            'progress' => $program->type->strategy()->progressText($program, $enrollment->stamps, Locale::current()),
            'wallet' => $enrollment->wallet->value,
        ];
    }

    /**
     * The session key holding the id of the card the visitor got by joining the given program.
     */
    private function joinedEnrollmentSessionKey(Program $program): string
    {
        return self::SESSION_KEY.'.'.$program->id;
    }
}
