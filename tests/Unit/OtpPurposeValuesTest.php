<?php

use App\Domain\Auth\Otp\OtpPurpose;

test('otp purpose values are pinned: stored rows reference them', function () {
    expect(array_map(fn (OtpPurpose $purpose) => $purpose->value, OtpPurpose::cases()))->toBe(['signup', 'reset']);
});
