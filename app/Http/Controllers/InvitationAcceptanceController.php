<?php

namespace App\Http\Controllers;

use App\Actions\AcceptInvitation;
use App\Models\Invitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class InvitationAcceptanceController extends Controller
{
    /**
     * Show the invitation the signed link points to.
     */
    public function show(Request $request, Invitation $invitation): Response
    {
        if (! $invitation->isPending()) {
            return Inertia::render('invitations/invalid');
        }

        $user = $request->user();

        if ($user === null) {
            $request->session()->put(Invitation::SESSION_KEY, $invitation->token);
            redirect()->setIntendedUrl($request->fullUrl());
        }

        return Inertia::render('invitations/show', [
            'invitation' => [
                'token' => $invitation->token,
                'business_name' => $invitation->business->name,
                'email' => $invitation->email,
            ],
            'canAccept' => $user?->can('accept', $invitation) ?? false,
        ]);
    }

    /**
     * Accept the invitation as the logged in user.
     */
    public function store(Request $request, Invitation $invitation, AcceptInvitation $acceptInvitation): RedirectResponse
    {
        Gate::authorize('accept', $invitation);

        $acceptInvitation->accept($invitation, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('You joined :business.', ['business' => $invitation->business->name])]);

        return to_route('dashboard');
    }
}
