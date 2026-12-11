<?php

use App\Models\Business;
use App\Models\Membership;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('a user can switch to another business they belong to', function () {
    $user = User::factory()->withBusiness()->create();
    $otherBusiness = Membership::factory()->staff()->for($user)->create()->business;

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->put(route('current-business.update'), ['business_id' => $otherBusiness->id])
        ->assertRedirect(route('dashboard'));

    $this->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('currentBusiness.id', $otherBusiness->id)
            ->where('currentBusiness.name', $otherBusiness->name)
            ->where('currentBusiness.role', 'staff'));
});

test('switching to a business the user does not belong to is forbidden', function () {
    $user = User::factory()->withBusiness()->create();
    $ownBusiness = $user->businesses()->sole();
    $strangersBusiness = Business::factory()->ownedBy(User::factory()->create())->create();

    $this->actingAs($user)
        ->put(route('current-business.update'), ['business_id' => $strangersBusiness->id])
        ->assertForbidden();

    $this->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('currentBusiness.id', $ownBusiness->id));
});

test('the sidebar lists only the businesses the user belongs to', function () {
    $user = User::factory()->withBusiness()->create();
    $ownBusiness = $user->businesses()->sole();
    $staffBusiness = Membership::factory()->staff()->for($user)->create()->business;
    Business::factory()->ownedBy(User::factory()->create())->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('businesses', 2)
            ->where('businesses', fn ($businesses) => collect($businesses)->pluck('id')->sort()->values()->all()
                === collect([$ownBusiness->id, $staffBusiness->id])->sort()->values()->all()));
});

test('a user removed from their current business falls back to another of their businesses', function () {
    $user = User::factory()->withBusiness()->create();
    $remainingBusiness = $user->businesses()->sole();
    $membership = Membership::factory()->staff()->for($user)->create();

    $this->actingAs($user)
        ->put(route('current-business.update'), ['business_id' => $membership->business_id]);

    $membership->delete();

    $this->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('currentBusiness.id', $remainingBusiness->id));
});

test('a user removed from their only business is sent to create one', function () {
    $user = User::factory()->create();
    $membership = Membership::factory()->staff()->for($user)->create();

    $this->actingAs($user)
        ->put(route('current-business.update'), ['business_id' => $membership->business_id]);

    $membership->delete();

    $this->get(route('dashboard'))->assertRedirect(route('businesses.create'));
});

test('switching without choosing a business is forbidden', function () {
    $user = User::factory()->withBusiness()->create();

    $this->actingAs($user)
        ->put(route('current-business.update'))
        ->assertForbidden();
});
