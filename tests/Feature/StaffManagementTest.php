<?php

use App\Models\Invitation;
use App\Models\Membership;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Inertia\Testing\AssertableInertia as Assert;

test('the owner sees the staff members and pending invitations of the current business', function () {
    $owner = User::factory()->withBusiness()->create();
    $business = $owner->businesses()->sole();
    $staff = User::factory()->create(['name' => 'Amine', 'email' => 'amine@example.com']);
    Membership::factory()->staff()->for($business)->for($staff)->create();
    Invitation::factory()->for($business)->create(['email' => 'pending@example.com']);
    Invitation::factory()->for($business)->expired()->create(['email' => 'expired@example.com']);
    Invitation::factory()->for($business)->accepted()->create(['email' => 'accepted@example.com']);
    Invitation::factory()->create(['email' => 'other-business@example.com']);

    $this->actingAs($owner)
        ->get(route('staff.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/staff')
            ->has('members', 1)
            ->where('members.0.name', 'Amine')
            ->where('members.0.email', 'amine@example.com')
            ->has('invitations', 1)
            ->where('invitations.0.email', 'pending@example.com'));
});

test('the owner can remove a staff member, who loses access to the business immediately', function () {
    $owner = User::factory()->withBusiness()->create();
    $business = $owner->businesses()->sole();
    $staff = User::factory()->create();
    $membership = Membership::factory()->staff()->for($business)->for($staff)->create();

    $this->actingAs($staff)->get(route('dashboard'))->assertOk();
    expect($staff->currentBusiness()?->is($business))->toBeTrue();

    $this->actingAs($owner)
        ->delete(route('staff.destroy', $membership))
        ->assertRedirect(route('staff.index'));

    expect(Membership::find($membership->id))->toBeNull();

    $this->actingAs($staff)
        ->get(route('dashboard'))
        ->assertRedirect(route('businesses.create'));
});

test('the owner cannot remove their own membership', function () {
    $owner = User::factory()->withBusiness()->create();
    $membership = $owner->memberships()->sole();

    $this->actingAs($owner)
        ->delete(route('staff.destroy', $membership))
        ->assertForbidden();

    expect($membership->fresh())->not->toBeNull();
});

test('an owner cannot remove staff or revoke invitations of a business they do not own', function () {
    $owner = User::factory()->withBusiness()->create();
    $foreignMembership = Membership::factory()->staff()->create();
    $foreignInvitation = Invitation::factory()->create();

    $this->actingAs($owner)->delete(route('staff.destroy', $foreignMembership))->assertForbidden();
    $this->actingAs($owner)->delete(route('invitations.destroy', $foreignInvitation))->assertForbidden();

    expect($foreignMembership->fresh())->not->toBeNull()
        ->and($foreignInvitation->fresh())->not->toBeNull();
});

test('staff cannot manage the staff of their business', function () {
    $staff = User::factory()->create();
    $business = Membership::factory()->staff()->for($staff)->create()->business;
    $colleague = Membership::factory()->staff()->for($business)->create();
    $invitation = Invitation::factory()->for($business)->create();

    $this->actingAs($staff)->get(route('staff.index'))->assertForbidden();
    $this->actingAs($staff)->post(route('invitations.store'), ['email' => 'friend@example.com'])->assertForbidden();
    $this->actingAs($staff)->delete(route('invitations.destroy', $invitation))->assertForbidden();
    $this->actingAs($staff)->delete(route('staff.destroy', $colleague))->assertForbidden();

    expect(Invitation::count())->toBe(1)
        ->and($colleague->fresh())->not->toBeNull();
});

test('an email that is already a member or already invited cannot be invited again', function () {
    $owner = User::factory()->withBusiness()->create(['email' => 'owner@example.com']);
    $business = $owner->businesses()->sole();
    Invitation::factory()->for($business)->create(['email' => 'pending@example.com']);

    $this->actingAs($owner)
        ->post(route('invitations.store'), ['email' => 'OWNER@example.com'])
        ->assertSessionHasErrors(['email' => 'This person is already a member of the business.']);

    $this->actingAs($owner)
        ->post(route('invitations.store'), ['email' => 'pending@example.com'])
        ->assertSessionHasErrors(['email' => 'This email has already been invited.']);

    expect(Invitation::count())->toBe(1);
});

test('a member whose stored email has capitals cannot be invited again', function () {
    $owner = User::factory()->withBusiness()->create();
    $staff = User::factory()->create(['email' => 'Amine@Example.com']);
    Membership::factory()->staff()->for($owner->businesses()->sole())->for($staff)->create();

    $this->actingAs($owner)
        ->post(route('invitations.store'), ['email' => 'amine@example.com'])
        ->assertSessionHasErrors(['email' => 'This person is already a member of the business.']);
});

test('an invitation needs a valid email', function () {
    $owner = User::factory()->withBusiness()->create();

    $this->actingAs($owner)
        ->post(route('invitations.store'), ['email' => 'not-an-email'])
        ->assertSessionHasErrors(['email' => 'The email field must be a valid email address.']);
});

test('the owner has every business ability while staff may only use the counter', function () {
    $owner = User::factory()->withBusiness()->create();
    $business = $owner->businesses()->sole();
    $staff = User::factory()->create();
    Membership::factory()->staff()->for($business)->for($staff)->create();
    $stranger = User::factory()->create();

    expect(Gate::forUser($owner)->allows('update', $business))->toBeTrue()
        ->and(Gate::forUser($owner)->allows('manageStaff', $business))->toBeTrue()
        ->and(Gate::forUser($owner)->allows('useCounter', $business))->toBeTrue()
        ->and(Gate::forUser($staff)->allows('update', $business))->toBeFalse()
        ->and(Gate::forUser($staff)->allows('manageStaff', $business))->toBeFalse()
        ->and(Gate::forUser($staff)->allows('useCounter', $business))->toBeTrue()
        ->and(Gate::forUser($stranger)->allows('useCounter', $business))->toBeFalse();
});
