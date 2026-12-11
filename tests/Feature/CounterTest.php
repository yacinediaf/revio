<?php

use App\Enums\LoyaltyEventType;
use App\Models\Business;
use App\Models\Customer;
use App\Models\Enrollment;
use App\Models\Membership;
use App\Models\Program;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Fakes\RecordingWalletPassDriver;

/**
 * A member of staff of the given business.
 */
function staffOf(Business $business): User
{
    $staff = User::factory()->create();
    Membership::factory()->staff()->for($business)->for($staff)->create();

    return $staff;
}

/**
 * The owner of a new business.
 */
function counterOwner(): User
{
    return User::factory()->withBusiness()->create();
}

test('staff can look up a customer by phone and see their cards in the current business', function () {
    $business = Business::factory()->create();
    $coffee = Program::factory()->for($business)->create(['name' => ['fr' => 'Carte café'], 'stamps_required' => 8]);
    $lunch = Program::factory()->for($business)->create(['name' => ['fr' => 'Carte déjeuner'], 'stamps_required' => 5]);
    $customer = Customer::factory()->for($business)->create(['full_name' => 'Amina Benali', 'phone' => '+213555123456']);
    $coffeeCard = Enrollment::factory()->for($coffee)->for($customer)->create(['stamps' => 3]);
    $lunchCard = Enrollment::factory()->for($lunch)->for($customer)->create(['stamps' => 5]);

    $this->actingAs(staffOf($business))
        ->get(route('counter.show', ['phone' => '0555 12 34 56']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('counter/show')
            ->where('phone', '0555 12 34 56')
            ->where('customer.full_name', 'Amina Benali')
            ->where('customer.phone', '+213555123456')
            ->has('customer.enrollments', 2)
            ->where('customer.enrollments.0.id', $coffeeCard->id)
            ->where('customer.enrollments.0.program_name', 'Carte café')
            ->where('customer.enrollments.0.stamps', 3)
            ->where('customer.enrollments.0.stamps_required', 8)
            ->where('customer.enrollments.0.reward_ready', false)
            ->where('customer.enrollments.1.id', $lunchCard->id)
            ->where('customer.enrollments.1.reward_ready', true)
            ->where('customer.enrollments.1.progress', 'Reward ready'));
});

test('the owner can look up a customer by phone too', function () {
    $owner = counterOwner();
    $business = $owner->businesses()->sole();
    Customer::factory()->for($business)->create(['full_name' => 'Amina Benali', 'phone' => '+213555123456']);

    $this->actingAs($owner)
        ->get(route('counter.show', ['phone' => '+213 555 12 34 56']))
        ->assertInertia(fn (Assert $page) => $page->where('customer.full_name', 'Amina Benali'));
});

test('the lookup finds only an exact phone match in the current business', function (string $phone) {
    $business = Business::factory()->create();
    Customer::factory()->for($business)->create(['phone' => '+213555123456']);
    Customer::factory()->create(['phone' => '+213661223344']);

    $this->actingAs(staffOf($business))
        ->get(route('counter.show', ['phone' => $phone]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('customer', null));
})->with([
    'another customer\'s number' => '0555123457',
    'a customer of another business' => '0661223344',
]);

test('the counter lists no customer until a phone number is typed', function () {
    $business = Business::factory()->create();
    Customer::factory()->for($business)->create();

    $this->actingAs(staffOf($business))
        ->get(route('counter.show'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('counter/show')
            ->where('phone', null)
            ->where('customer', null));
});

test('the lookup rejects a phone number that is not valid', function () {
    $business = Business::factory()->create();

    $this->actingAs(staffOf($business))
        ->from(route('counter.show'))
        ->get(route('counter.show', ['phone' => '0555']))
        ->assertRedirect(route('counter.show'))
        ->assertSessionHasErrors('phone');
});

test('staff can stamp a card, which logs the stamp and syncs the pass', function () {
    $wallet = RecordingWalletPassDriver::fake();
    $enrollment = Enrollment::factory()->create(['stamps' => 3]);
    $staff = staffOf($enrollment->program->business);
    $this->freezeSecond();

    $this->actingAs($staff)
        ->from(route('counter.show', ['phone' => '0555123456']))
        ->post(route('counter.stamp', $enrollment))
        ->assertRedirect(route('counter.show', ['phone' => '0555123456']))
        ->assertSessionHasNoErrors();

    $enrollment->refresh();
    expect($enrollment->stamps)->toBe(4)
        ->and($enrollment->last_stamped_at->equalTo(now()))->toBeTrue();

    $event = $enrollment->events()->sole();
    expect($event->type)->toBe(LoyaltyEventType::Stamp)
        ->and($event->delta)->toBe(1)
        ->and($event->user_id)->toBe($staff->id);

    $wallet->assertEnrollmentSynced($enrollment, 4);
});

test('a card stamped within the cooldown is refused with the time left', function () {
    $wallet = RecordingWalletPassDriver::fake();
    $this->freezeSecond();
    $program = Program::factory()->create(['stamp_cooldown_minutes' => 60]);
    $enrollment = Enrollment::factory()->for($program)->create(['stamps' => 3, 'last_stamped_at' => now()->subMinutes(15)]);

    $this->actingAs(staffOf($program->business))
        ->post(route('counter.stamp', $enrollment))
        ->assertSessionHasErrors(['stamp' => 'This card was stamped recently. It can be stamped again in 45 minutes.']);

    expect($enrollment->refresh()->stamps)->toBe(3)
        ->and($enrollment->events()->count())->toBe(0);
    $wallet->assertNothingRequested();
});

test('a card can be stamped again once the cooldown is over', function () {
    $this->freezeSecond();
    $program = Program::factory()->create(['stamp_cooldown_minutes' => 60]);
    $enrollment = Enrollment::factory()->for($program)->create(['stamps' => 3, 'last_stamped_at' => now()->subMinutes(60)]);

    $this->actingAs(staffOf($program->business))
        ->post(route('counter.stamp', $enrollment))
        ->assertSessionHasNoErrors();

    expect($enrollment->refresh()->stamps)->toBe(4);
});

test('the counter shows when a card in its cooldown can be stamped again', function () {
    $this->freezeSecond();
    $program = Program::factory()->create(['stamp_cooldown_minutes' => 60]);
    $customer = Customer::factory()->for($program->business)->create(['phone' => '+213555123456']);
    Enrollment::factory()->for($program)->for($customer)->create(['last_stamped_at' => now()->subMinutes(15)]);

    $this->actingAs(staffOf($program->business))
        ->get(route('counter.show', ['phone' => '0555123456']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('customer.enrollments.0.next_stamp_at', now()->addMinutes(45)->toIso8601String()));
});

test('stamping a card that is not in a wallet asks nothing of the wallet', function () {
    $wallet = RecordingWalletPassDriver::fake();
    $enrollment = Enrollment::factory()->withoutWallet()->create();

    $this->actingAs(staffOf($enrollment->program->business))
        ->post(route('counter.stamp', $enrollment))
        ->assertSessionHasNoErrors();

    expect($enrollment->refresh()->stamps)->toBe(1);
    $wallet->assertNothingRequested();
});

test('staff can redeem a full card, carrying the extra stamps over, which logs the redemption and syncs the pass', function () {
    $wallet = RecordingWalletPassDriver::fake();
    $program = Program::factory()->create(['stamps_required' => 8]);
    $enrollment = Enrollment::factory()->for($program)->create(['stamps' => 10]);
    $staff = staffOf($program->business);

    $this->actingAs($staff)
        ->from(route('counter.show'))
        ->post(route('counter.redeem', $enrollment))
        ->assertRedirect(route('counter.show'))
        ->assertSessionHasNoErrors();

    expect($enrollment->refresh()->stamps)->toBe(2);

    $event = $enrollment->events()->sole();
    expect($event->type)->toBe(LoyaltyEventType::Redeem)
        ->and($event->delta)->toBe(-8)
        ->and($event->user_id)->toBe($staff->id);

    $wallet->assertEnrollmentSynced($enrollment, 2);
});

test('a card that is not full cannot be redeemed', function () {
    $wallet = RecordingWalletPassDriver::fake();
    $program = Program::factory()->create(['stamps_required' => 8]);
    $enrollment = Enrollment::factory()->for($program)->create(['stamps' => 7]);

    $this->actingAs(staffOf($program->business))
        ->post(route('counter.redeem', $enrollment))
        ->assertSessionHasErrors(['redeem' => 'This card does not have enough stamps for the reward yet.']);

    expect($enrollment->refresh()->stamps)->toBe(7)
        ->and($enrollment->events()->count())->toBe(0);
    $wallet->assertNothingRequested();
});

test('a card of another business cannot be stamped or redeemed', function (string $action) {
    $wallet = RecordingWalletPassDriver::fake();
    $owner = counterOwner();
    $foreignCard = Enrollment::factory()->full()->create();

    $this->actingAs($owner)
        ->post(route($action, $foreignCard))
        ->assertNotFound();

    expect($foreignCard->events()->count())->toBe(0);
    $wallet->assertNothingRequested();
})->with(['stamp' => 'counter.stamp', 'redeem' => 'counter.redeem']);

test('a member of two businesses cannot stamp or redeem a card of the business they are not working in', function (string $action) {
    $staff = counterOwner();
    $otherBusiness = Business::factory()->create();
    Membership::factory()->staff()->for($otherBusiness)->for($staff)->create();
    $otherBusinessCard = Enrollment::factory()->full()->for(Program::factory()->for($otherBusiness))->create();

    $this->actingAs($staff)
        ->post(route($action, $otherBusinessCard))
        ->assertNotFound();

    expect($otherBusinessCard->events()->count())->toBe(0);
})->with(['stamp' => 'counter.stamp', 'redeem' => 'counter.redeem']);

test('a card of an archived program cannot be stamped or redeemed', function (string $action) {
    $wallet = RecordingWalletPassDriver::fake();
    $program = Program::factory()->archived()->create();
    $enrollment = Enrollment::factory()->full()->for($program)->create();
    $stamps = $enrollment->stamps;

    $this->actingAs(staffOf($program->business))
        ->post(route($action, $enrollment))
        ->assertForbidden();

    expect($enrollment->refresh()->stamps)->toBe($stamps)
        ->and($enrollment->events()->count())->toBe(0);
    $wallet->assertNothingRequested();
})->with(['stamp' => 'counter.stamp', 'redeem' => 'counter.redeem']);

test('the counter shows which cards belong to an archived program', function () {
    $program = Program::factory()->archived()->create();
    $customer = Customer::factory()->for($program->business)->create(['phone' => '+213555123456']);
    Enrollment::factory()->for($program)->for($customer)->create();

    $this->actingAs(staffOf($program->business))
        ->get(route('counter.show', ['phone' => '0555123456']))
        ->assertInertia(fn (Assert $page) => $page->where('customer.enrollments.0.archived', true));
});

test('guests are sent to log in from the counter', function () {
    $enrollment = Enrollment::factory()->create();

    $this->get(route('counter.show'))->assertRedirect(route('login'));
    $this->post(route('counter.stamp', $enrollment))->assertRedirect(route('login'));
    $this->post(route('counter.redeem', $enrollment))->assertRedirect(route('login'));
});
