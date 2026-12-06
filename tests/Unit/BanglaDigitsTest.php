<?php

use App\Support\BanglaDigits;

it('converts digits both ways', function () {
    expect(BanglaDigits::toBangla('RX-2026 09'))->toBe('RX-২০২৬ ০৯')
        ->and(BanglaDigits::toLatin('০১৭১২৩৪৫৬৭৮'))->toBe('01712345678');
});
