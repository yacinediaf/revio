<?php

use App\Enums\Locale;
use App\Models\Business;
use App\Models\Membership;
use App\Models\Program;
use App\Models\User;

/**
 * A program of a business owned by the given user, named in every language.
 */
function posterProgram(User $owner, Locale $businessLocale = Locale::French): Program
{
    $business = Business::factory()->ownedBy($owner)->create(['default_locale' => $businessLocale]);

    return Program::factory()->for($business)->create([
        'slug' => 'carte-cafe-ab12cd',
        'name' => ['fr' => 'Carte café', 'ar' => 'بطاقة القهوة', 'en' => 'Coffee card'],
        'reward_text' => ['fr' => 'Un café offert', 'ar' => 'قهوة مجانية', 'en' => 'A free coffee'],
    ]);
}

test('the poster shows the card name, reward and call to action in the chosen language', function (string $locale, string $name, string $callToAction, string $direction) {
    $owner = User::factory()->create(['locale' => 'fr']);
    $program = posterProgram($owner);

    $this->actingAs($owner)
        ->get(route('programs.poster', ['program' => $program, 'locale' => $locale]))
        ->assertOk()
        ->assertSee("<html lang=\"{$locale}\" dir=\"{$direction}\">", false)
        ->assertSee($name)
        ->assertSee($callToAction);
})->with([
    'Arabic' => ['ar', 'بطاقة القهوة', 'امسح للحصول على بطاقة الولاء الخاصة بك', 'rtl'],
    'French' => ['fr', 'Carte café', 'Scannez pour obtenir votre carte de fidélité', 'ltr'],
    'English' => ['en', 'Coffee card', 'Scan to get your loyalty card', 'ltr'],
]);

test('the poster falls back to French for a missing card name translation', function () {
    $owner = User::factory()->create();
    $program = posterProgram($owner);
    $program->update(['name' => ['fr' => 'Carte café']]);

    $this->actingAs($owner)
        ->get(route('programs.poster', ['program' => $program, 'locale' => 'en']))
        ->assertSee('Carte café')
        ->assertSee('Scan to get your loyalty card');
});

test('the poster defaults to the business language', function () {
    $owner = User::factory()->create(['locale' => 'en']);
    $program = posterProgram($owner, Locale::Arabic);

    $this->actingAs($owner)
        ->get(route('programs.poster', $program))
        ->assertSee('<html lang="ar" dir="rtl">', false)
        ->assertSee('بطاقة القهوة');
});

test('the poster prints on A5 with the business logo and the join QR', function () {
    $owner = User::factory()->create();
    $program = posterProgram($owner);
    $program->business->update(['logo_path' => 'logos/cafe.png']);

    $this->actingAs($owner)
        ->get(route('programs.poster', $program))
        ->assertSee('size: A5', false)
        ->assertSee('logos/cafe.png', false)
        ->assertSee('<svg', false)
        ->assertSee(url('join/carte-cafe-ab12cd'));
});

test('the poster rejects an unsupported language', function () {
    $owner = User::factory()->create();
    $program = posterProgram($owner);

    $this->actingAs($owner)
        ->get(route('programs.poster', ['program' => $program, 'locale' => 'de']))
        ->assertSessionHasErrors('locale');
});

test('staff cannot print the poster', function () {
    $staff = User::factory()->create();
    $business = Membership::factory()->staff()->for($staff)->create()->business;
    $program = Program::factory()->for($business)->create();

    $this->actingAs($staff)->get(route('programs.poster', $program))->assertForbidden();
});

test('the owner cannot print the poster of a program outside the current business', function () {
    $owner = User::factory()->withBusiness()->create();
    $program = Program::factory()->create();

    $this->actingAs($owner)->get(route('programs.poster', $program))->assertNotFound();
});
