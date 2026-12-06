<?php

use App\Models\User;
use Illuminate\Support\Str;

it('gives users a uuid v7 id', function () {
    $user = User::factory()->create();

    expect($user->id)->toBeString()
        ->and(Str::isUuid($user->id, 7))->toBeTrue()
        ->and($user->fresh()->locale)->toBeNull()
        ->and($user->fresh()->is_demo)->toBeFalse();
});
