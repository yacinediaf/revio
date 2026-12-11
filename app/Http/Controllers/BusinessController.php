<?php

namespace App\Http\Controllers;

use App\Enums\Locale;
use App\Enums\MembershipRole;
use App\Http\Requests\BusinessRequest;
use App\Models\Business;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class BusinessController extends Controller
{
    /**
     * Show the form for creating a business.
     */
    public function create(): Response
    {
        return Inertia::render('businesses/create');
    }

    /**
     * Create a business owned by the user and start working in it.
     */
    public function store(BusinessRequest $request): RedirectResponse
    {
        $user = $request->user();

        $business = DB::transaction(function () use ($request, $user): Business {
            $business = Business::create([
                'name' => $request->validated('name'),
                'default_locale' => $request->enum('default_locale', Locale::class),
                'logo_path' => $request->file('logo')?->store('logos', 'public'),
            ]);

            $business->users()->attach($user, ['role' => MembershipRole::Owner]);

            return $business;
        });

        $user->switchBusiness($business);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Business created.')]);

        return to_route('dashboard');
    }

    /**
     * Show the details of the business the user is working in.
     */
    public function edit(Request $request): Response
    {
        $business = $request->user()->currentBusiness();

        Gate::authorize('update', $business);

        return Inertia::render('settings/business', [
            'business' => [
                'name' => $business->name,
                'logo_url' => $business->logo_url,
                'default_locale' => $business->default_locale->value,
            ],
        ]);
    }

    /**
     * Update the details of the business the user is working in.
     */
    public function update(BusinessRequest $request): RedirectResponse
    {
        $business = $request->user()->currentBusiness();

        Gate::authorize('update', $business);

        $previousLogoPath = $business->logo_path;

        $business->fill([
            'name' => $request->validated('name'),
            'default_locale' => $request->enum('default_locale', Locale::class),
        ]);

        if ($request->hasFile('logo')) {
            $business->logo_path = $request->file('logo')->store('logos', 'public');
        }

        $business->save();

        if ($previousLogoPath !== null && $previousLogoPath !== $business->logo_path) {
            Storage::disk('public')->delete($previousLogoPath);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Business updated.')]);

        return to_route('business.edit');
    }
}
