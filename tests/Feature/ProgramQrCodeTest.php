<?php

use App\Models\Membership;
use App\Models\Program;
use App\Models\User;
use App\Support\QrCode;

test('the owner can download the join QR as a PNG encoding the absolute join URL', function () {
    $owner = User::factory()->withBusiness()->create();
    $program = Program::factory()->for($owner->businesses()->sole())->create(['slug' => 'carte-cafe-ab12cd']);

    $response = $this->actingAs($owner)->get(route('programs.qr', [$program, 'png']));

    $response->assertOk()
        ->assertHeader('Content-Type', 'image/png')
        ->assertDownload('carte-cafe-ab12cd-qr.png');
    expect(getimagesizefromstring($response->getContent())['mime'] ?? null)->toBe('image/png')
        ->and($response->getContent())->toBe(QrCode::png(url('join/carte-cafe-ab12cd')));
});

test('the owner can download the join QR as an SVG encoding the absolute join URL', function () {
    $owner = User::factory()->withBusiness()->create();
    $program = Program::factory()->for($owner->businesses()->sole())->create(['slug' => 'carte-cafe-ab12cd']);

    $response = $this->actingAs($owner)->get(route('programs.qr', [$program, 'svg']));

    $response->assertOk()
        ->assertHeader('Content-Type', 'image/svg+xml')
        ->assertDownload('carte-cafe-ab12cd-qr.svg');
    expect(simplexml_load_string($response->getContent())->getName())->toBe('svg')
        ->and($response->getContent())->toBe(QrCode::svg(url('join/carte-cafe-ab12cd')));
});

test('the QR is only offered as PNG or SVG', function () {
    $owner = User::factory()->withBusiness()->create();
    $program = Program::factory()->for($owner->businesses()->sole())->create();

    $this->actingAs($owner)->get("/programs/{$program->id}/qr.gif")->assertNotFound();
});

test('staff cannot download the join QR', function () {
    $staff = User::factory()->create();
    $business = Membership::factory()->staff()->for($staff)->create()->business;
    $program = Program::factory()->for($business)->create();

    $this->actingAs($staff)->get(route('programs.qr', [$program, 'png']))->assertForbidden();
});

test('the owner cannot download the QR of a program outside the current business', function () {
    $owner = User::factory()->withBusiness()->create();
    $program = Program::factory()->create();

    $this->actingAs($owner)->get(route('programs.qr', [$program, 'svg']))->assertNotFound();
});
