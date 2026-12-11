<?php

use App\Enums\Locale;
use App\Enums\Wallet;
use App\Models\Business;
use App\Models\Customer;
use App\Models\Enrollment;
use App\Models\Program;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

const ANDROID_USER_AGENT = 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0 Mobile Safari/537.36';
const IPHONE_USER_AGENT = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.5 Mobile/15E148 Safari/604.1';
const DESKTOP_USER_AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0 Safari/537.36';

/**
 * A coffee card, named in every language, of a business with a logo.
 */
function coffeeCard(bool $archived = false): Program
{
    $business = Business::factory()->create(['name' => 'Café Nour', 'logo_path' => 'logos/nour.png']);
    $factory = Program::factory()->for($business);

    return ($archived ? $factory->archived() : $factory)->create([
        'slug' => 'carte-cafe-ab12cd',
        'name' => ['fr' => 'Carte café', 'ar' => 'بطاقة القهوة', 'en' => 'Coffee card'],
        'reward_text' => ['fr' => 'Un café offert', 'ar' => 'قهوة مجانية', 'en' => 'A free coffee'],
        'stamps_required' => 8,
    ]);
}

/**
 * Submit the join form of the program from the given device, by default as Amina from an Android phone.
 *
 * @param  array<string, string>  $details
 */
function joinAs(TestCase $test, Program $program, array $details = [], string $userAgent = ANDROID_USER_AGENT, string $language = 'fr'): TestResponse
{
    return $test->withHeaders(['Accept-Language' => $language, 'User-Agent' => $userAgent])
        ->post(route('join.store', $program), [
            'full_name' => 'Amina Benali',
            'phone' => '0555123456',
            'consent' => '1',
            ...$details,
        ]);
}

test('the join page shows the business and program branding in the visitor\'s language, right to left in Arabic', function () {
    $program = coffeeCard();

    $this->withHeaders(['Accept-Language' => 'ar-DZ,ar;q=0.9', 'User-Agent' => ANDROID_USER_AGENT])
        ->get(route('join.show', $program))
        ->assertOk()
        ->assertSee('<html lang="ar" dir="rtl"', false)
        ->assertInertia(fn (Assert $page) => $page
            ->component('join/show')
            ->where('locale', 'ar')
            ->where('direction', 'rtl')
            ->where('program.business_name', 'Café Nour')
            ->where('program.logo_url', fn (string $url) => str_ends_with($url, 'logos/nour.png'))
            ->where('program.name', 'بطاقة القهوة')
            ->where('program.reward_text', 'قهوة مجانية')
            ->where('program.stamps_required', 8));
});

test('a visitor can switch the join page to another language', function () {
    $program = coffeeCard();

    $this->withHeaders(['Accept-Language' => 'fr-FR', 'User-Agent' => ANDROID_USER_AGENT])
        ->from(route('join.show', $program))
        ->put(route('locale.update'), ['locale' => 'en'])
        ->assertRedirect(route('join.show', $program));

    $this->withHeaders(['Accept-Language' => 'fr-FR', 'User-Agent' => ANDROID_USER_AGENT])
        ->get(route('join.show', $program))
        ->assertInertia(fn (Assert $page) => $page
            ->where('locale', 'en')
            ->where('program.name', 'Coffee card'));
});

test('a desktop visitor is shown the join QR to scan with their phone', function () {
    $program = coffeeCard();

    $this->withHeaders(['Accept-Language' => 'fr-FR', 'User-Agent' => DESKTOP_USER_AGENT])
        ->get(route('join.show', $program))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('join/desktop')
            ->where('program.name', 'Carte café')
            ->where('qrCode', fn (string $svg) => str_starts_with($svg, '<svg')));
});

test('an archived program shows a closed page instead of the join form', function () {
    $program = coffeeCard(archived: true);

    $this->withHeaders(['Accept-Language' => 'fr-FR', 'User-Agent' => ANDROID_USER_AGENT])
        ->get(route('join.show', $program))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('join/closed')
            ->where('program.name', 'Carte café'));
});

test('an unknown program slug is not found', function () {
    $this->get(route('join.show', 'nope-000000'))->assertNotFound();
});

test('joining for the first time registers the customer with a new card, with their consent, E.164 phone and language', function () {
    $program = coffeeCard();
    $this->freezeSecond();

    joinAs($this, $program, ['phone' => '0555 12 34 56'], language: 'ar-DZ')
        ->assertRedirectToRoute('join.card', $program);

    $customer = Customer::sole();
    expect($customer->business_id)->toBe($program->business_id)
        ->and($customer->full_name)->toBe('Amina Benali')
        ->and($customer->phone)->toBe('+213555123456')
        ->and($customer->locale)->toBe(Locale::Arabic)
        ->and($customer->consented_at->equalTo(now()))->toBeTrue();

    $enrollment = Enrollment::sole();
    expect($enrollment->customer_id)->toBe($customer->id)
        ->and($enrollment->program_id)->toBe($program->id)
        ->and($enrollment->stamps)->toBe(0)
        ->and($enrollment->wallet)->toBe(Wallet::Google)
        ->and($enrollment->pass_token)->toHaveLength(40);
});

test('after joining from Android the customer sees their card, ready for Google Wallet', function () {
    $program = coffeeCard();

    joinAs($this, $program, language: 'en');

    $this->withHeaders(['Accept-Language' => 'en', 'User-Agent' => ANDROID_USER_AGENT])
        ->get(route('join.card', $program))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('join/joined')
            ->where('program.name', 'Coffee card')
            ->where('card.customer_name', 'Amina Benali')
            ->where('card.stamps', 0)
            ->where('card.progress', '0 / 8 stamps')
            ->where('card.wallet', 'google'));
});

test('the card page sends visitors who have not joined back to the join form', function () {
    $program = coffeeCard();

    $this->get(route('join.card', $program))->assertRedirectToRoute('join.show', $program);
});

test('joining requires consent to the privacy notice', function () {
    $program = coffeeCard();

    joinAs($this, $program, ['consent' => ''])->assertSessionHasErrors('consent');

    expect(Customer::count())->toBe(0);
});

test('joining rejects a phone number that is not valid', function (string $phone) {
    $program = coffeeCard();

    joinAs($this, $program, ['phone' => $phone])->assertSessionHasErrors('phone');

    expect(Customer::count())->toBe(0);
})->with(['too short' => '0555', 'letters' => 'not a phone']);

test('an invalid phone number is explained in the visitor\'s language', function (string $language, string $message) {
    $program = coffeeCard();

    joinAs($this, $program, ['phone' => '0555'], language: $language)
        ->assertSessionHasErrors(['phone' => $message]);
})->with([
    'English' => ['en', 'The phone number field must be a valid phone number.'],
    'French' => ['fr', 'Le champ numéro de téléphone doit être un numéro de téléphone valide.'],
    'Arabic' => ['ar', 'يجب أن يكون حقل رقم الهاتف رقم هاتف صالحًا.'],
]);

test('local and international spellings of an Algerian number are the same customer', function (string $phone) {
    $program = coffeeCard();

    joinAs($this, $program, ['phone' => $phone])->assertRedirectToRoute('join.card', $program);

    expect(Customer::sole()->phone)->toBe('+213555123456');
})->with(['local' => '0555-12-34-56', 'international' => '+213 555 12 34 56', 'international with 00' => '00213555123456']);

test('every card gets its own pass token', function () {
    $program = coffeeCard();

    joinAs($this, $program);
    joinAs($this, $program, ['full_name' => 'Karim Haddad', 'phone' => '0661223344']);

    expect($program->enrollments()->pluck('pass_token')->unique())->toHaveCount(2);
});

test('a returning customer whose name matches gets their existing card back with its stamps', function (string $typedName) {
    $program = coffeeCard();
    $customer = Customer::factory()->for($program->business)->create(['full_name' => 'Amina Benâli', 'phone' => '+213555123456']);
    $enrollment = Enrollment::factory()->for($program)->for($customer)->create(['stamps' => 5]);

    joinAs($this, $program, ['full_name' => $typedName, 'phone' => '0555 12 34 56'])
        ->assertRedirectToRoute('join.card', $program);

    expect(Customer::count())->toBe(1)
        ->and(Enrollment::sole()->is($enrollment))->toBeTrue();

    $this->withHeader('User-Agent', ANDROID_USER_AGENT)
        ->get(route('join.card', $program))
        ->assertInertia(fn (Assert $page) => $page->where('card.stamps', 5));
})->with([
    'same spelling' => 'Amina Benâli',
    'other case and no accent' => 'AMINA benali',
    'extra spaces' => '  amina   Benali ',
]);

test('a returning customer with Arabic diacritics left out is recognized', function () {
    $program = coffeeCard();
    Customer::factory()->for($program->business)->create(['full_name' => 'أَمِينَة بن علي', 'phone' => '+213555123456']);

    joinAs($this, $program, ['full_name' => 'امينة  بن علي'])->assertRedirectToRoute('join.card', $program);

    expect(Customer::count())->toBe(1);
});

test('a customer joining a second program of the same business keeps their registration and gets a new card', function () {
    $program = coffeeCard();
    $lunchCard = Program::factory()->for($program->business)->create();
    $customer = Customer::factory()->for($program->business)->create(['full_name' => 'Amina Benali', 'phone' => '+213555123456']);
    Enrollment::factory()->for($program)->for($customer)->create(['stamps' => 3]);

    joinAs($this, $lunchCard)->assertRedirectToRoute('join.card', $lunchCard);

    expect(Customer::sole()->is($customer))->toBeTrue()
        ->and($customer->enrollments()->pluck('program_id')->sort()->values()->all())->toBe([$program->id, $lunchCard->id]);
});

test('the same phone at another business is a different customer', function () {
    $program = coffeeCard();
    Customer::factory()->create(['full_name' => 'Someone Else', 'phone' => '+213555123456']);

    joinAs($this, $program)->assertRedirectToRoute('join.card', $program);

    expect(Customer::count())->toBe(2);
});

test('a known phone number with another name is refused and told to ask staff, without changing anything', function () {
    $program = coffeeCard();
    $customer = Customer::factory()->for($program->business)->create(['full_name' => 'Amina Benali', 'phone' => '+213555123456']);
    $enrollment = Enrollment::factory()->for($program)->for($customer)->withoutWallet()->create(['stamps' => 5]);
    $lunchCard = Program::factory()->for($program->business)->create();

    $this->from(route('join.show', $lunchCard));
    joinAs($this, $lunchCard, ['full_name' => 'Karim Haddad'], language: 'en')
        ->assertRedirectToRoute('join.show', $lunchCard)
        ->assertSessionHasErrors(['phone' => 'This phone number is already registered under another name. Please ask a member of staff for help.']);

    $this->get(route('join.card', $lunchCard))->assertRedirectToRoute('join.show', $lunchCard);
    expect($customer->fresh()->only(['full_name', 'updated_at']))->toEqual($customer->only(['full_name', 'updated_at']))
        ->and($enrollment->fresh()->wallet)->toBe(Wallet::None)
        ->and($lunchCard->enrollments()->count())->toBe(0);
});

test('a customer joining from an iPhone is registered without a wallet and told Apple Wallet is coming soon', function (string $userAgent) {
    $program = coffeeCard();

    joinAs($this, $program, userAgent: $userAgent)->assertRedirectToRoute('join.card', $program);

    expect(Enrollment::sole()->wallet)->toBe(Wallet::None);

    $this->withHeader('User-Agent', $userAgent)
        ->get(route('join.card', $program))
        ->assertInertia(fn (Assert $page) => $page->where('card.wallet', 'none'));
})->with([
    'iPhone' => IPHONE_USER_AGENT,
    'other mobile' => 'Mozilla/5.0 (Mobile; rv:48.0) Gecko/48.0 Firefox/48.0 KAIOS/2.5',
]);

test('an archived program refuses new customers', function () {
    $program = coffeeCard(archived: true);

    joinAs($this, $program)->assertRedirectToRoute('join.show', $program);

    expect(Customer::count())->toBe(0);
});

test('joining is rate limited per visitor', function () {
    $program = coffeeCard();

    foreach (range(1, 10) as $attempt) {
        joinAs($this, $program)->assertRedirect();
    }

    joinAs($this, $program)->assertTooManyRequests();
});
