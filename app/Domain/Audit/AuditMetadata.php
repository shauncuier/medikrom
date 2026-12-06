<?php

namespace App\Domain\Audit;

/**
 * Audit metadata may carry identifiers and codes only, never names, free text or clinical content.
 */
final class AuditMetadata
{
    public const MAX_KEYS = 20;

    public const MAX_VALUE_LENGTH = 100;

    /**
     * @param  array<array-key, mixed>  $metadata
     * @return array<string, int|bool|string|null>
     *
     * @throws InvalidAuditMetadata
     */
    public static function validate(array $metadata): array
    {
        if (count($metadata) > self::MAX_KEYS) {
            throw InvalidAuditMetadata::because('more than '.self::MAX_KEYS.' keys');
        }

        foreach ($metadata as $key => $value) {
            if (! is_string($key) || preg_match('/^[a-z_]{1,40}$/D', $key) !== 1) {
                throw InvalidAuditMetadata::because('keys must be 1-40 characters of a-z and underscore');
            }

            if (! self::isAllowedValue($value)) {
                throw InvalidAuditMetadata::because("value of [{$key}] must be an integer, boolean, null, or an id/code of at most ".self::MAX_VALUE_LENGTH.' characters');
            }
        }

        /** @var array<string, int|bool|string|null> $metadata */
        return $metadata;
    }

    private static function isAllowedValue(mixed $value): bool
    {
        if ($value === null || is_int($value) || is_bool($value)) {
            return true;
        }

        return is_string($value)
            && strlen($value) <= self::MAX_VALUE_LENGTH
            && preg_match('/^[A-Za-z0-9_.:\\\\-]+$/D', $value) === 1;
    }
}
