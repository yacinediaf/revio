<?php

use App\Enums\Locale;
use App\Models\Business;
use App\Models\Membership;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('a verified user can create a business and becomes its owner', function () {
    Storage::fake('public');
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('businesses.store'), [
        'name' => 'Café des Amis',
        'logo' => UploadedFile::fake()->image('logo.png'),
        'default_locale' => 'ar',
    ]);

    $business = Business::sole();

    $response->assertSessionHasNoErrors()->assertRedirect(route('dashboard'));
    expect($business->name)->toBe('Café des Amis')
        ->and($business->default_locale)->toBe(Locale::Arabic)
        ->and($business->owner()?->is($user))->toBeTrue();
    Storage::disk('public')->assertExists($business->logo_path);
});

test('unverified users cannot create a business', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->post(route('businesses.store'), ['name' => 'Café des Amis', 'default_locale' => 'fr'])
        ->assertRedirect(route('verification.notice'));

    expect(Business::count())->toBe(0);
});

test('a business needs a name and a supported default locale', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('businesses.store'), ['default_locale' => 'de'])
        ->assertSessionHasErrors([
            'name' => 'The name field is required.',
            'default_locale' => 'The selected default locale is invalid.',
        ]);

    expect(Business::count())->toBe(0);
});

test('the business logo must be an image', function () {
    Storage::fake('public');
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('businesses.store'), [
            'name' => 'Café des Amis',
            'default_locale' => 'fr',
            'logo' => UploadedFile::fake()->create('logo.pdf', 10, 'application/pdf'),
        ])
        ->assertSessionHasErrors(['logo' => 'The logo field must be an image.']);
});

test('the business logo must be at most 2 MB', function () {
    Storage::fake('public');
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('businesses.store'), [
            'name' => 'Café des Amis',
            'default_locale' => 'fr',
            'logo' => UploadedFile::fake()->image('logo.png')->size(2049),
        ])
        ->assertSessionHasErrors(['logo' => 'The logo field must not be greater than 2048 kilobytes.']);
});

test('the business logo must be a jpg, png or webp image', function () {
    Storage::fake('public');
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('businesses.store'), [
            'name' => 'Café des Amis',
            'default_locale' => 'fr',
            'logo' => UploadedFile::fake()->image('logo.gif'),
        ])
        ->assertSessionHasErrors(['logo' => 'The logo field must be a file of type: jpg, jpeg, png, webp.']);
});

test('a user with no business is sent to create one before using the dashboard', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('businesses.create'));
});

test('a user with no business can open the create business page', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('businesses.create'))
        ->assertInertia(fn (Assert $page) => $page->component('businesses/create'));
});

test('the owner can see the current business details', function () {
    $user = User::factory()->withBusiness()->create();
    $business = $user->businesses()->sole();

    $this->actingAs($user)
        ->get(route('business.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/business')
            ->where('business.name', $business->name)
            ->where('business.default_locale', 'fr'));
});

test('the owner can edit the business details', function () {
    Storage::fake('public');
    $user = User::factory()->withBusiness()->create();
    $business = $user->businesses()->sole();

    $this->actingAs($user)
        ->patch(route('business.update'), [
            'name' => 'Barbier El Djazair',
            'default_locale' => 'en',
            'logo' => UploadedFile::fake()->image('new-logo.png'),
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('business.edit'));

    $business->refresh();
    expect($business->name)->toBe('Barbier El Djazair')
        ->and($business->default_locale)->toBe(Locale::English);
    Storage::disk('public')->assertExists($business->logo_path);
});

test('replacing the logo deletes the previous one', function () {
    Storage::fake('public');
    $previousLogo = UploadedFile::fake()->image('old-logo.png')->store('logos', 'public');
    $user = User::factory()->create();
    Business::factory()->ownedBy($user)->create(['logo_path' => $previousLogo]);

    $this->actingAs($user)->patch(route('business.update'), [
        'name' => 'Café des Amis',
        'default_locale' => 'fr',
        'logo' => UploadedFile::fake()->image('new-logo.png'),
    ]);

    Storage::disk('public')->assertMissing($previousLogo);
});

test('editing without a new logo keeps the current one', function () {
    Storage::fake('public');
    $logo = UploadedFile::fake()->image('logo.png')->store('logos', 'public');
    $user = User::factory()->create();
    $business = Business::factory()->ownedBy($user)->create(['logo_path' => $logo]);

    $this->actingAs($user)->patch(route('business.update'), [
        'name' => 'Café des Amis',
        'default_locale' => 'fr',
    ]);

    expect($business->refresh()->logo_path)->toBe($logo);
    Storage::disk('public')->assertExists($logo);
});

test('staff cannot open the business settings', function () {
    $user = User::factory()->create();
    Membership::factory()->staff()->for($user)->create();

    $this->actingAs($user)
        ->get(route('business.edit'))
        ->assertForbidden();
});

test('editing a business validates its details', function () {
    $user = User::factory()->withBusiness()->create();

    $this->actingAs($user)
        ->patch(route('business.update'), ['name' => '', 'default_locale' => 'de'])
        ->assertSessionHasErrors([
            'name' => 'The name field is required.',
            'default_locale' => 'The selected default locale is invalid.',
        ]);
});

test('staff cannot edit the business details', function () {
    $user = User::factory()->create();
    $business = Membership::factory()->staff()->for($user)->create()->business;

    $this->actingAs($user)
        ->patch(route('business.update'), ['name' => 'Hijacked', 'default_locale' => 'fr'])
        ->assertForbidden();

    expect($business->refresh()->name)->not->toBe('Hijacked');
});

test('the owner edits only the business they are currently working in', function () {
    $user = User::factory()->withBusiness()->create();
    $firstBusiness = $user->businesses()->sole();
    $secondBusiness = Business::factory()->ownedBy($user)->create();

    $this->actingAs($user)->put(route('current-business.update'), ['business_id' => $secondBusiness->id]);

    $this->patch(route('business.update'), ['name' => 'Renamed', 'default_locale' => 'fr']);

    expect($secondBusiness->refresh()->name)->toBe('Renamed')
        ->and($firstBusiness->refresh()->name)->not->toBe('Renamed');
});
