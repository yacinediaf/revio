<?php

namespace App\Http\Controllers;

use App\Enums\MembershipRole;
use App\Http\Requests\InvitationRequest;
use App\Models\Invitation;
use App\Notifications\StaffInvitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;

class InvitationController extends Controller
{
    /**
     * Invite an email to join the business the user is working in as staff.
     */
    public function store(InvitationRequest $request): RedirectResponse
    {
        $invitation = $request->business()->invitations()->create([
            'email' => $request->email(),
            'role' => MembershipRole::Staff,
            'expires_at' => now()->addDays(Invitation::LIFETIME_IN_DAYS),
        ]);

        Notification::route('mail', $invitation->email)->notify(new StaffInvitation($invitation));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Invitation sent.')]);

        return to_route('staff.index');
    }

    /**
     * Revoke a pending invitation.
     */
    public function destroy(Invitation $invitation): RedirectResponse
    {
        Gate::authorize('delete', $invitation);

        $invitation->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Invitation revoked.')]);

        return to_route('staff.index');
    }
}
