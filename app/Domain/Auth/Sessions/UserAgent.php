<?php

namespace App\Domain\Auth\Sessions;

/**
 * A rough browser and platform name for the sessions list. Good enough to recognise a device;
 * never used for security decisions.
 */
final class UserAgent
{
    /** @var array<string, string> checked in order: Edge and Opera also say Chrome, Chrome also says Safari */
    private const BROWSERS = [
        'Edg/' => 'Edge',
        'OPR/' => 'Opera',
        'SamsungBrowser/' => 'Samsung Internet',
        'UCBrowser/' => 'UC Browser',
        'Firefox/' => 'Firefox',
        'FxiOS/' => 'Firefox',
        'CriOS/' => 'Chrome',
        'Chrome/' => 'Chrome',
        'Safari/' => 'Safari',
    ];

    /** @var array<string, string> */
    private const PLATFORMS = [
        'Android' => 'Android',
        'iPhone' => 'iOS',
        'iPad' => 'iPadOS',
        'Windows' => 'Windows',
        'Macintosh' => 'macOS',
        'CrOS' => 'ChromeOS',
        'Linux' => 'Linux',
    ];

    /** @return array{browser: string|null, platform: string|null, mobile: bool} */
    public static function describe(?string $userAgent): array
    {
        $userAgent ??= '';

        return [
            'browser' => self::first(self::BROWSERS, $userAgent),
            'platform' => self::first(self::PLATFORMS, $userAgent),
            'mobile' => preg_match('/Mobile|Android|iPhone/i', $userAgent) === 1,
        ];
    }

    /** @param array<string, string> $needles */
    private static function first(array $needles, string $userAgent): ?string
    {
        foreach ($needles as $needle => $name) {
            if (str_contains($userAgent, $needle)) {
                return $name;
            }
        }

        return null;
    }
}
