<?php

use App\Enums\MembershipRole;
use App\Models\Invitation;
use App\Models\User;
use App\Notifications\StaffInvitation;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

test('the owner can invite an email as staff, and the invitation is emailed with a signed link', function () {
    Notification::fake();
    $owner = User::factory()->withBusiness()->create();
    $business = $owner->businesses()->sole();

    $this->actingAs($owner)
        ->post(route('invitations.store'), ['email' => 'Amine@Example.com'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('staff.index'));

    $invitation = Invitation::sole();
    expect($invitation->business->is($business))->toBeTrue()
        ->and($invitation->email)->toBe('amine@example.com')
        ->and($invitation->role)->toBe(MembershipRole::Staff)
        ->and($invitation->accepted_at)->toBeNull();

    Notification::assertSentOnDemand(
        StaffInvitation::class,
        function (StaffInvitation $notification, array $channels, AnonymousNotifiable $notifiable) use ($invitation): bool {
            $url = $notification->toMail($notifiable)->actionUrl;

            return $notifiable->routes['mail'] === 'amine@example.com'
                && str_contains($url, $invitation->token)
                && str_contains($url, 'signature=');
        },
    );
});

test('an existing user accepting the invitation while logged in becomes staff and starts working in the business', function () {
    $invitation = Invitation::factory()->create(['email' => 'amine@example.com']);
    $user = User::factory()->create(['email' => 'amine@example.com']);

    $this->actingAs($user)
        ->post(route('invitations.accept', $invitation->token))
        ->assertRedirect(route('dashboard'));

    $membership = $user->memberships()->sole();
    expect($membership->business_id)->toBe($invitation->business_id)
        ->and($membership->role)->toBe(MembershipRole::Staff)
        ->and($invitation->refresh()->accepted_at)->not->toBeNull()
        ->and($user->currentBusiness()?->is($invitation->business))->toBeTrue();
});

test('a logged in user sees who invited them when following the signed link', function () {
    $invitation = Invitation::factory()->create(['email' => 'amine@example.com']);
    $user = User::factory()->create(['email' => 'amine@example.com']);

    $this->actingAs($user)
        ->get($invitation->url())
        ->assertInertia(fn (Assert $page) => $page
            ->component('invitations/show')
            ->where('invitation.business_name', $invitation->business->name)
            ->where('invitation.email', 'amine@example.com'));
});

test('the invitation link must carry a valid signature', function () {
    $invitation = Invitation::factory()->create();

    $this->get(route('invitations.show', $invitation->token))->assertForbidden();
});

test('a logged in user cannot accept an invitation sent to another email', function () {
    $invitation = Invitation::factory()->create(['email' => 'amine@example.com']);
    $user = User::factory()->create(['email' => 'someone-else@example.com']);

    $this->actingAs($user)
        ->post(route('invitations.accept', $invitation->token))
        ->assertForbidden();

    expect($user->memberships()->exists())->toBeFalse()
        ->and($invitation->refresh()->accepted_at)->toBeNull();
});

test('expired invitations are rejected', function () {
    $invitation = Invitation::factory()->expired()->create(['email' => 'amine@example.com']);
    $user = User::factory()->create(['email' => 'amine@example.com']);

    $this->actingAs($user)->get($invitation->url())
        ->assertInertia(fn (Assert $page) => $page->component('invitations/invalid'));

    $this->actingAs($user)
        ->post(route('invitations.accept', $invitation->token))
        ->assertForbidden();

    expect($user->memberships()->exists())->toBeFalse();
});

test('already used invitations are rejected', function () {
    $invitation = Invitation::factory()->accepted()->create(['email' => 'amine@example.com']);
    $user = User::factory()->create(['email' => 'amine@example.com']);

    $this->actingAs($user)
        ->post(route('invitations.accept', $invitation->token))
        ->assertForbidden();

    expect($user->memberships()->exists())->toBeFalse();
});

test('revoked invitations are rejected', function () {
    $owner = User::factory()->withBusiness()->create();
    $invitation = Invitation::factory()
        ->for($owner->businesses()->sole())
        ->create(['email' => 'amine@example.com']);
    $url = $invitation->url();
    $invitee = User::factory()->create(['email' => 'amine@example.com']);

    $this->actingAs($owner)
        ->delete(route('invitations.destroy', $invitation))
        ->assertRedirect(route('staff.index'));

    $this->actingAs($invitee)->get($url)
        ->assertInertia(fn (Assert $page) => $page->component('invitations/invalid'));
    $this->actingAs($invitee)->post(route('invitations.accept', $invitation->token))->assertNotFound();

    expect($invitee->memberships()->exists())->toBeFalse();
});

test('a guest following the link and registering with the invited email automatically becomes staff', function () {
    $invitation = Invitation::factory()->create(['email' => 'amine@example.com']);

    $this->get($invitation->url())
        ->assertInertia(fn (Assert $page) => $page
            ->component('invitations/show')
            ->where('canAccept', false));

    $this->get(route('register'))
        ->assertInertia(fn (Assert $page) => $page->where('invitationEmail', 'amine@example.com'));

    $this->post(route('register.store'), [
        'name' => 'Amine',
        'email' => 'amine@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertRedirect(route('dashboard'));

    $user = User::where('email', 'amine@example.com')->sole();
    $membership = $user->memberships()->sole();
    expect($membership->business_id)->toBe($invitation->business_id)
        ->and($membership->role)->toBe(MembershipRole::Staff)
        ->and($user->hasVerifiedEmail())->toBeTrue()
        ->and($invitation->refresh()->accepted_at)->not->toBeNull();

    $this->get(route('dashboard'))->assertOk();
});

test('registering with another email than the invited one does not join the business', function () {
    $invitation = Invitation::factory()->create(['email' => 'amine@example.com']);

    $this->get($invitation->url());

    $this->post(route('register.store'), [
        'name' => 'Someone',
        'email' => 'someone@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $user = User::where('email', 'someone@example.com')->sole();
    expect($user->memberships()->exists())->toBeFalse()
        ->and($user->hasVerifiedEmail())->toBeFalse()
        ->and($invitation->refresh()->accepted_at)->toBeNull();
});
