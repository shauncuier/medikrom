<?php

use App\Models\User;

test('a verified email does not verify a phone account whose number is unproven', function () {
    $user = User::factory()->unverifiedPhone()->create(['email' => 'squatter@example.com', 'email_verified_at' => now()]);

    expect($user->isVerified())->toBeFalse();

    $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('phone.verify.show'));
    $this->actingAs($user)->get(route('phone.verify.show'))->assertOk();
});

test('an unproven phone account cannot add an email', function () {
    $user = User::factory()->unverifiedPhone()->create();

    $this->actingAs($user)->patch(route('profile.update'), ['name' => $user->name, 'email' => 'squatter@example.com'])
        ->assertSessionHasErrors(['email' => __('auth.verify_phone_first')]);

    expect($user->fresh()->email)->toBeNull();
});

test('an unproven phone account can still save its name', function () {
    $user = User::factory()->unverifiedPhone()->create();

    $this->actingAs($user)->patch(route('profile.update'), ['name' => 'Rahima Begum', 'email' => ''])
        ->assertSessionHasNoErrors();

    expect($user->fresh()->name)->toBe('Rahima Begum');
});

test('a proven phone account can add an email', function () {
    $user = User::factory()->withPhone()->create();

    $this->actingAs($user)->patch(route('profile.update'), ['name' => $user->name, 'email' => 'owner@example.com'])
        ->assertSessionHasNoErrors();

    expect($user->fresh()->email)->toBe('owner@example.com');
});

test('an unproven phone account cannot turn on two-factor', function () {
    $user = User::factory()->unverifiedPhone()->create();

    $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()])
        ->post(route('two-factor.enable'))
        ->assertRedirect(route('phone.verify.show'));

    expect($user->fresh()->two_factor_secret)->toBeNull();
});

test('an unproven phone account cannot register a passkey', function () {
    $user = User::factory()->unverifiedPhone()->create();
    $session = ['auth.password_confirmed_at' => time()];

    $this->actingAs($user)->withSession($session)->getJson(route('passkey.registration-options'))->assertForbidden();
    $this->actingAs($user)->withSession($session)->postJson(route('passkey.store'), ['name' => 'Phone'])->assertForbidden();

    expect($user->passkeys()->count())->toBe(0);
});

test('a proven phone account can turn on two-factor and ask for passkey options', function () {
    $user = User::factory()->withPhone()->create();
    $session = ['auth.password_confirmed_at' => time()];

    $this->actingAs($user)->withSession($session)->post(route('two-factor.enable'))->assertSessionHasNoErrors();
    $this->actingAs($user)->withSession($session)->getJson(route('passkey.registration-options'))->assertOk();

    expect($user->fresh()->two_factor_secret)->not->toBeNull();
});
