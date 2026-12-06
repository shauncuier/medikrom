<?php

use App\Support\Phone;

it('normalises Bangladeshi mobile numbers to E.164', function (string $input) {
    expect(Phone::normalize($input))->toBe('+8801712345678');
})->with([
    'local' => '01712345678',
    'e164' => '+8801712345678',
    'without plus' => '8801712345678',
    'with spaces and dashes' => '01712-345 678',
    'bangla digits' => '০১৭১২৩৪৫৬৭৮',
    'bangla digits with country code' => '+৮৮০১৭১২৩৪৫৬৭৮',
    '00 prefix' => '008801712345678',
]);

it('accepts every operator prefix from 013 to 019', function (string $prefix) {
    expect(Phone::normalize("{$prefix}12345678"))->toBe("+88{$prefix}12345678");
})->with(['013', '014', '015', '016', '017', '018', '019']);

it('rejects anything that is not a Bangladeshi mobile number', function (string $input) {
    expect(Phone::normalize($input))->toBeNull()
        ->and(Phone::isValid($input))->toBeFalse();
})->with([
    'empty' => '',
    'too short' => '0171234567',
    'too long' => '017123456789',
    'landline' => '0223456789',
    'operator 012' => '01212345678',
    'operator 011' => '01112345678',
    'foreign' => '+447700900123',
    'letters' => '01712abc678',
    'plus in the middle' => '0171+2345678',
]);

it('shows only the last four digits', function () {
    expect(Phone::lastFour('+8801712345678'))->toBe('5678')
        ->and(Phone::mask('+8801712345678'))->toBe('+880*******5678');
});
