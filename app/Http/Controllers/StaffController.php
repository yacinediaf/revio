<?php

namespace App\Http\Controllers;

use App\Enums\MembershipRole;
use App\Models\Invitation;
use App\Models\Membership;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class StaffController extends Controller
{
    /**
     * Show the staff of the business the user is working in, and its pending invitations.
     */
    public function index(Request $request): Response
    {
        $business = $request->user()->currentBusiness();

        Gate::authorize('manageStaff', $business);

        return Inertia::render('settings/staff', [
            'members' => $business->memberships()
                ->where('role', MembershipRole::Staff)
                ->with('user:id,name,email')
                ->oldest()
                ->get()
                ->map(fn (Membership $membership): array => [
                    'id' => $membership->id,
                    'name' => $membership->user->name,
                    'email' => $membership->user->email,
                    'joined_at' => $membership->created_at?->toIso8601String(),
                ]),
            'invitations' => $business->invitations()
                ->pending()
                ->latest()
                ->get()
                ->map(fn (Invitation $invitation): array => [
                    'id' => $invitation->id,
                    'email' => $invitation->email,
                    'expires_at' => $invitation->expires_at->toIso8601String(),
                ]),
        ]);
    }

    /**
     * Remove a staff member from the business. They lose access on their next request.
     */
    public function destroy(Membership $membership): RedirectResponse
    {
        Gate::authorize('delete', $membership);

        $membership->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Staff member removed.')]);

        return to_route('staff.index');
    }
}
