<?php

use App\Enums\ProgramType;
use App\Models\Business;
use App\Models\Membership;
use App\Models\Program;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * A valid set of Program fields, overridable per test.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function programFields(array $overrides = []): array
{
    return array_replace([
        'type' => 'stamps',
        'name' => ['fr' => 'Carte café', 'ar' => 'بطاقة القهوة', 'en' => 'Coffee card'],
        'reward_text' => ['fr' => 'Un café offert', 'ar' => 'قهوة مجانية', 'en' => 'A free coffee'],
        'background_color' => '#1F2937',
        'stamps_required' => 10,
        'stamp_cooldown_minutes' => 60,
    ], $overrides);
}

test('the owner can create a stamp program for the current business', function () {
    Storage::fake('public');
    $owner = User::factory()->withBusiness()->create();
    $business = $owner->businesses()->sole();

    $response = $this->actingAs($owner)->post(route('programs.store'), programFields([
        'logo' => UploadedFile::fake()->image('logo.png'),
        'hero_image' => UploadedFile::fake()->image('hero.jpg', 1032, 336),
    ]));

    $program = Program::sole();

    $response->assertSessionHasNoErrors()->assertRedirect(route('programs.edit', $program));
    expect($program->business->is($business))->toBeTrue()
        ->and($program->type)->toBe(ProgramType::Stamps)
        ->and($program->name)->toBe(['fr' => 'Carte café', 'ar' => 'بطاقة القهوة', 'en' => 'Coffee card'])
        ->and($program->reward_text['fr'])->toBe('Un café offert')
        ->and($program->background_color)->toBe('#1F2937')
        ->and($program->stamps_required)->toBe(10)
        ->and($program->stamp_cooldown_minutes)->toBe(60)
        ->and($program->slug)->not->toBeEmpty()
        ->and($program->archived_at)->toBeNull();
    Storage::disk('public')->assertExists([$program->logo_path, $program->hero_image_path]);
});

test('staff cannot create a program', function () {
    $staff = User::factory()->create();
    Membership::factory()->staff()->for($staff)->create();

    $this->actingAs($staff)
        ->post(route('programs.store'), programFields())
        ->assertForbidden();

    expect(Program::count())->toBe(0);
});

test('a program needs a French name and reward, while Arabic and English are optional', function () {
    $owner = User::factory()->withBusiness()->create();

    $this->actingAs($owner)
        ->post(route('programs.store'), programFields([
            'name' => ['fr' => '', 'ar' => 'بطاقة القهوة'],
            'reward_text' => ['en' => 'A free coffee'],
        ]))
        ->assertSessionHasErrors([
            'name.fr' => 'The French name field is required.',
            'reward_text.fr' => 'The French reward field is required.',
        ])
        ->assertSessionDoesntHaveErrors(['name.ar', 'reward_text.en']);

    $this->post(route('programs.store'), programFields([
        'name' => ['fr' => 'Carte café', 'ar' => '', 'en' => null],
        'reward_text' => ['fr' => 'Un café offert'],
    ]))->assertSessionHasNoErrors();

    expect(Program::sole()->name)->toBe(['fr' => 'Carte café']);
});

test('the background color must be a hex color', function (string $color) {
    $owner = User::factory()->withBusiness()->create();

    $this->actingAs($owner)
        ->post(route('programs.store'), programFields(['background_color' => $color]))
        ->assertSessionHasErrors('background_color');
})->with(['red', '#12345', '#GGGGGG', '#1234567', '#FFF']);

test('a program requires between 1 and 50 stamps', function (int $stampsRequired) {
    $owner = User::factory()->withBusiness()->create();

    $this->actingAs($owner)
        ->post(route('programs.store'), programFields(['stamps_required' => $stampsRequired]))
        ->assertSessionHasErrors('stamps_required');
})->with([0, 51]);

test('the stamp cooldown cannot be negative', function () {
    $owner = User::factory()->withBusiness()->create();

    $this->actingAs($owner)
        ->post(route('programs.store'), programFields(['stamp_cooldown_minutes' => -1]))
        ->assertSessionHasErrors('stamp_cooldown_minutes');

    $this->post(route('programs.store'), programFields(['stamp_cooldown_minutes' => 0]))
        ->assertSessionHasNoErrors();
});

test('a program only accepts a supported type', function () {
    $owner = User::factory()->withBusiness()->create();

    $this->actingAs($owner)
        ->post(route('programs.store'), programFields(['type' => 'points']))
        ->assertSessionHasErrors('type');
});

test('program images must be jpg, png or webp images of limited size', function (string $field, UploadedFile $file) {
    Storage::fake('public');
    $owner = User::factory()->withBusiness()->create();

    $this->actingAs($owner)
        ->post(route('programs.store'), programFields([$field => $file]))
        ->assertSessionHasErrors($field);
})->with([
    'logo not an image' => ['logo', fn () => UploadedFile::fake()->create('logo.pdf', 10, 'application/pdf')],
    'logo gif' => ['logo', fn () => UploadedFile::fake()->image('logo.gif')],
    'logo over 2 MB' => ['logo', fn () => UploadedFile::fake()->image('logo.png')->size(2049)],
    'hero not an image' => ['hero_image', fn () => UploadedFile::fake()->create('hero.pdf', 10, 'application/pdf')],
    'hero over 4 MB' => ['hero_image', fn () => UploadedFile::fake()->image('hero.png')->size(4097)],
]);

test('the owner sees the programs of the current business, named in their language', function () {
    $owner = User::factory()->withBusiness()->create(['locale' => 'en']);
    $business = $owner->businesses()->sole();
    Program::factory()->for($business)->create(['name' => ['fr' => 'Carte café', 'en' => 'Coffee card']]);
    Program::factory()->for($business)->archived()->create(['name' => ['fr' => 'Carte déjeuner']]);
    Program::factory()->create(['name' => ['fr' => 'Autre entreprise']]);

    $this->actingAs($owner)
        ->get(route('programs.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('programs/index')
            ->has('programs', 2)
            ->where('programs.0.name', 'Coffee card')
            ->where('programs.0.archived', false)
            ->where('programs.1.name', 'Carte déjeuner')
            ->where('programs.1.archived', true));
});

test('the owner can open the create program page', function () {
    $owner = User::factory()->withBusiness()->create();

    $this->actingAs($owner)
        ->get(route('programs.create'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('programs/create')
            ->where('defaults.stamp_cooldown_minutes', 60));
});

test('staff cannot list, open or edit programs', function () {
    $staff = User::factory()->create();
    $business = Membership::factory()->staff()->for($staff)->create()->business;
    $program = Program::factory()->for($business)->create();

    $this->actingAs($staff);
    $this->get(route('programs.index'))->assertForbidden();
    $this->get(route('programs.create'))->assertForbidden();
    $this->get(route('programs.edit', $program))->assertForbidden();
    $this->put(route('programs.update', $program), programFields(['type' => null]))->assertForbidden();
});

test('the owner can open a program in the editor', function () {
    $owner = User::factory()->withBusiness()->create();
    $program = Program::factory()->for($owner->businesses()->sole())->create([
        'slug' => 'carte-cafe-ab12cd',
        'name' => ['fr' => 'Carte café', 'ar' => 'بطاقة القهوة'],
        'stamps_required' => 8,
    ]);

    $this->actingAs($owner)
        ->get(route('programs.edit', $program))
        ->assertInertia(fn (Assert $page) => $page
            ->component('programs/edit')
            ->where('program.id', $program->id)
            ->where('program.name', ['fr' => 'Carte café', 'ar' => 'بطاقة القهوة', 'en' => ''])
            ->where('program.stamps_required', 8)
            ->where('program.join_url', url('join/carte-cafe-ab12cd')));
});

test('the owner can edit a program', function () {
    Storage::fake('public');
    $owner = User::factory()->withBusiness()->create();
    $program = Program::factory()->for($owner->businesses()->sole())->create(['slug' => 'carte-cafe-ab12cd']);

    $this->actingAs($owner)
        ->put(route('programs.update', $program), programFields([
            'type' => null,
            'name' => ['fr' => 'Carte thé'],
            'reward_text' => ['fr' => 'Un thé offert', 'en' => 'A free tea'],
            'background_color' => '#00aa55',
            'stamps_required' => 6,
            'stamp_cooldown_minutes' => 30,
            'hero_image' => UploadedFile::fake()->image('hero.png'),
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('programs.edit', $program));

    $program->refresh();
    expect($program->name)->toBe(['fr' => 'Carte thé'])
        ->and($program->reward_text)->toBe(['fr' => 'Un thé offert', 'en' => 'A free tea'])
        ->and($program->background_color)->toBe('#00AA55')
        ->and($program->stamps_required)->toBe(6)
        ->and($program->stamp_cooldown_minutes)->toBe(30)
        ->and($program->slug)->toBe('carte-cafe-ab12cd');
    Storage::disk('public')->assertExists($program->hero_image_path);
});

test('replacing or removing program images deletes the previous files', function () {
    Storage::fake('public');
    $previousLogo = UploadedFile::fake()->image('old-logo.png')->store('programs/logos', 'public');
    $previousHero = UploadedFile::fake()->image('old-hero.png')->store('programs/heroes', 'public');
    $owner = User::factory()->withBusiness()->create();
    $program = Program::factory()->for($owner->businesses()->sole())->create([
        'logo_path' => $previousLogo,
        'hero_image_path' => $previousHero,
    ]);

    $this->actingAs($owner)->put(route('programs.update', $program), programFields([
        'type' => null,
        'logo' => UploadedFile::fake()->image('new-logo.png'),
        'remove_hero_image' => true,
    ]))->assertSessionHasNoErrors();

    $program->refresh();
    expect($program->hero_image_path)->toBeNull();
    Storage::disk('public')->assertExists($program->logo_path);
    Storage::disk('public')->assertMissing([$previousLogo, $previousHero]);
});

test('the program type cannot be changed once created', function () {
    $owner = User::factory()->withBusiness()->create();
    $program = Program::factory()->for($owner->businesses()->sole())->create();

    $this->actingAs($owner)
        ->put(route('programs.update', $program), programFields(['type' => 'stamps']))
        ->assertSessionHasErrors('type');
});

test('the owner cannot open or edit a program of a business they are not working in', function () {
    $owner = User::factory()->withBusiness()->create();
    $otherBusiness = Business::factory()->ownedBy($owner)->create();
    $program = Program::factory()->for($otherBusiness)->create(['name' => ['fr' => 'Carte café']]);

    $this->actingAs($owner)->get(route('programs.edit', $program))->assertNotFound();
    $this->put(route('programs.update', $program), programFields(['type' => null, 'name' => ['fr' => 'Volée']]))
        ->assertNotFound();

    expect($program->refresh()->name)->toBe(['fr' => 'Carte café']);
});

test('an owner cannot edit the program of a business they do not belong to', function () {
    $owner = User::factory()->withBusiness()->create();
    $program = Program::factory()->create();

    $this->actingAs($owner)->get(route('programs.edit', $program))->assertNotFound();
});
