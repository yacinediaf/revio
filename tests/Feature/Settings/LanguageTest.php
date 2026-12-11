<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('language settings page is displayed', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('language.edit'))
        ->assertInertia(fn (Assert $page) => $page->component('settings/language'));
});

test('guests are redirected away from the language settings page', function () {
    $this->get(route('language.edit'))
        ->assertRedirect(route('login'));
});
