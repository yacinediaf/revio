<?php

use App\Enums\Locale;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests get their locale from the accept-language header', function () {
    $this->withHeader('Accept-Language', 'ar-DZ,ar;q=0.9,fr;q=0.8')
        ->get(route('login'))
        ->assertInertia(fn (Assert $page) => $page->where('locale', 'ar'));
});

test('guests fall back to french when no supported language is accepted', function () {
    $this->withHeader('Accept-Language', 'de-DE,de;q=0.9')
        ->get(route('login'))
        ->assertInertia(fn (Assert $page) => $page->where('locale', 'fr'));
});

test('guests can switch their locale for the rest of the session', function () {
    $this->withHeader('Accept-Language', 'fr-FR')
        ->from(route('login'))
        ->put(route('locale.update'), ['locale' => 'en'])
        ->assertRedirect(route('login'));

    $this->withHeader('Accept-Language', 'fr-FR')
        ->get(route('login'))
        ->assertInertia(fn (Assert $page) => $page->where('locale', 'en'));
});

test('unsupported locales are rejected', function () {
    $this->withHeader('Accept-Language', 'en')
        ->put(route('locale.update'), ['locale' => 'de'])
        ->assertSessionHasErrors(['locale' => 'The selected locale is invalid.']);
});

test('a locale is required to switch', function () {
    $this->withHeader('Accept-Language', 'en')
        ->put(route('locale.update'))
        ->assertSessionHasErrors(['locale' => 'The locale field is required.']);
});

test('users without a saved locale get their browser language', function () {
    $user = User::factory()->withBusiness()->create(['locale' => null]);

    $this->actingAs($user)
        ->withHeader('Accept-Language', 'en-GB')
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('locale', 'en'));
});

test('users can switch their dashboard locale and keep it across sessions', function () {
    $user = User::factory()->withBusiness()->create();

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->put(route('locale.update'), ['locale' => 'ar'])
        ->assertRedirect(route('dashboard'));

    $this->flushSession();

    $this->actingAs($user->fresh())
        ->withHeader('Accept-Language', 'en-US')
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('locale', 'ar'));
});

test('arabic pages render right-to-left with arabic strings', function () {
    $response = $this->withHeader('Accept-Language', 'ar')->get(route('login'));

    $response->assertSee('<html lang="ar" dir="rtl"', escape: false)
        ->assertInertia(fn (Assert $page) => $page->where('translations.Log in', 'تسجيل الدخول'));
});

test('french pages render left-to-right with french strings', function () {
    $response = $this->withHeader('Accept-Language', 'fr')->get(route('login'));

    $response->assertSee('<html lang="fr" dir="ltr"', escape: false)
        ->assertInertia(fn (Assert $page) => $page->where('translations.Log in', 'Se connecter'));
});

test('new users keep the locale they registered in', function () {
    $this->withHeader('Accept-Language', 'ar')->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    expect(User::firstWhere('email', 'test@example.com')->locale)->toBe(Locale::Arabic);
});

test('server messages are written in the active locale', function () {
    $user = User::factory()->create();

    $this->withHeader('Accept-Language', 'ar')
        ->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong-password'])
        ->assertSessionHasErrors(['email' => 'بيانات الاعتماد هذه غير مطابقة لسجلاتنا.']);
});

test('users keep their saved locale on the settings pages', function () {
    $user = User::factory()->create(['locale' => 'ar']);

    $this->actingAs($user)
        ->withHeader('Accept-Language', 'en-US')
        ->get(route('profile.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('locale', 'ar')
            ->where('direction', 'rtl'));
});
