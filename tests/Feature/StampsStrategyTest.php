<?php

use App\Enums\Locale;
use App\Enums\ProgramType;
use App\Models\Program;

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
