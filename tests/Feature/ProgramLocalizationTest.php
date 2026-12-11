<?php

use App\Enums\Locale;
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
