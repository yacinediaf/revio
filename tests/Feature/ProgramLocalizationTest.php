<?php

use App\Enums\Locale;
use App\Enums\ProgramType;
use App\Models\Program;

test('a program name and reward resolve to the requested locale', function () {
    $program = Program::factory()->make([
        'name' => ['fr' => 'Carte café', 'ar' => 'بطاقة القهوة', 'en' => 'Coffee card'],
        'reward_text' => ['fr' => 'Un café offert', 'ar' => 'قهوة مجانية', 'en' => 'A free coffee'],
    ]);

    expect($program->nameIn(Locale::Arabic))->toBe('بطاقة القهوة')
        ->and($program->rewardTextIn(Locale::English))->toBe('A free coffee');
});

test('a missing translation falls back to French', function () {
    $program = Program::factory()->make([
        'name' => ['fr' => 'Carte café', 'en' => ''],
        'reward_text' => ['fr' => 'Un café offert'],
    ]);

    expect($program->nameIn(Locale::English))->toBe('Carte café')
        ->and($program->rewardTextIn(Locale::Arabic))->toBe('Un café offert');
});

test('the stamps strategy shows progress towards the reward', function (Locale $locale, string $expected) {
    $program = Program::factory()->make(['type' => ProgramType::Stamps, 'stamps_required' => 10]);

    expect($program->type->strategy()->progressText($program, 3, $locale))->toBe($expected);
})->with([
    'French' => [Locale::French, '3 / 10 tampons'],
    'Arabic' => [Locale::Arabic, '3 / 10 طوابع'],
    'English' => [Locale::English, '3 / 10 stamps'],
]);

test('the stamps strategy shows the reward as ready once the card is full', function (int $balance, bool $isReady) {
    $program = Program::factory()->make(['type' => ProgramType::Stamps, 'stamps_required' => 10]);

    expect($program->type->strategy()->isRewardReady($program, $balance))->toBe($isReady);
})->with([
    'one stamp short' => [9, false],
    'exactly full' => [10, true],
    'with extra stamps' => [12, true],
]);

test('the stamps strategy tells a full card that the reward is ready', function () {
    $program = Program::factory()->make(['type' => ProgramType::Stamps, 'stamps_required' => 10]);

    expect($program->type->strategy()->progressText($program, 10, Locale::French))->toBe('Récompense prête');
});
