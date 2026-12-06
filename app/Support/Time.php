<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

final class Time
{
    public const ZONE = 'Asia/Dhaka';

    public static function local(CarbonInterface $utc): CarbonImmutable
    {
        return CarbonImmutable::instance($utc)->setTimezone(self::ZONE);
    }

    public static function format(CarbonInterface $utc, string $format, string $locale = 'en'): string
    {
        $formatted = self::local($utc)->format($format);

        return $locale === 'bn' ? BanglaDigits::toBangla($formatted) : $formatted;
    }
}
