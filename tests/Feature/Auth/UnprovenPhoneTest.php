<?php

use App\Models\User;

test('a verified email does not verify a phone account whose number is unproven', function () {
    $user = User::factory()->unverifiedPhone()->create(['email' => 'squatter@example.com', 'email_verified_at' => now()]);

    expect($user->isVerified())->toBeFalse();

    $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('phone.verify.show'));
    $this->actingAs($user)->get(route('phone.verify.show'))->assertOk();
});
