<?php

use App\Domain\Audit\AuditMetadata;
use App\Domain\Audit\InvalidAuditMetadata;

it('accepts ids, codes, flags and class names', function () {
    $metadata = [
        'from' => 'org:0199aaaa-bbbb-7ccc-8ddd-eeeeffff0000',
        'job' => 'App\\Jobs\\Foo::handle',
        'count' => 3,
        'flag' => true,
        'nothing' => null,
        'code' => 'cross-tenant.denied_1',
    ];

    expect(AuditMetadata::validate($metadata))->toBe($metadata)
        ->and(AuditMetadata::validate([]))->toBe([]);
});

it('rejects values that are not ids or codes', function (mixed $value) {
    expect(fn () => AuditMetadata::validate(['note' => $value]))->toThrow(InvalidAuditMetadata::class);
})->with([
    'sentence with spaces' => 'Dr Rahman saw the patient',
    'Bangla name' => 'রহিম',
    'nested array' => [['a' => 1]],
    'over 100 chars' => str_repeat('a', 101),
    'empty string' => '',
    'float' => 1.5,
    'phone with country code' => '8801712345678',
    'phone local' => '01712345678',
    'phone with hyphens' => '880-171-234',
    'phone as int' => 8801712345678,
    'negative phone-sized int' => -8801712345678,
]);

it('accepts a 100 char value', function () {
    expect(AuditMetadata::validate(['k' => str_repeat('a', 100)]))->toHaveKey('k');
});

it('rejects malformed keys', function (string $key) {
    expect(fn () => AuditMetadata::validate([$key => 1]))->toThrow(InvalidAuditMetadata::class);
})->with([
    'upper case' => 'Name',
    'space' => 'a b',
    'too long' => str_repeat('a', 41),
    'empty' => '',
]);

it('rejects a list and more than 20 keys', function () {
    expect(fn () => AuditMetadata::validate([1, 2]))->toThrow(InvalidAuditMetadata::class);

    $many = array_fill_keys(array_map(fn (int $i) => 'k'.str_repeat('a', $i), range(1, 21)), 1);

    expect(fn () => AuditMetadata::validate($many))->toThrow(InvalidAuditMetadata::class)
        ->and(AuditMetadata::validate(array_slice($many, 0, 20)))->toHaveCount(20);
});

it('still accepts uuids, prefixed ids, class names and small ints', function () {
    $metadata = [
        'id' => '0199aaaa-bbbb-7ccc-8ddd-eeeeffff0000',
        'workspace' => 'org:0199aaaa-bbbb-7ccc-8ddd-eeeeffff0000',
        'job' => 'App\\Jobs\\Foo::handle',
        'count' => 42,
        'big' => 999999999,
    ];

    expect(AuditMetadata::validate($metadata))->toBe($metadata);
});

it('accepts an all-digit uuid-shaped string', function () {
    $uuid = '01234567-8901-7234-8567-890123456789';

    expect(AuditMetadata::validate(['id' => $uuid]))->toBe(['id' => $uuid]);
});
