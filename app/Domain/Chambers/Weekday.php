<?php

namespace App\Domain\Chambers;

use App\Domain\Chambers\Models\ChamberSchedule;
use App\Support\BanglaDigits;
use Carbon\CarbonInterface;

/** Weekdays use Carbon numbering (0 = Sunday … 6 = Saturday); Bangladesh's week is shown from Saturday. */
final class Weekday
{
    /** @var list<int> Saturday first, as chambers plan their week */
    public const DISPLAY_ORDER = [6, 0, 1, 2, 3, 4, 5];

    public static function name(int $weekday): string
    {
        return __('app.weekdays.long.'.$weekday);
    }

    /** "17:00" → "5:00 PM" (Bangla digits in Bangla). */
    public static function time(string $time, ?string $locale = null): string
    {
        [$hour, $minute] = array_map('intval', explode(':', $time));
        $label = sprintf('%d:%02d %s', $hour % 12 === 0 ? 12 : $hour % 12, $minute, $hour < 12 ? 'AM' : 'PM');

        return ($locale ?? app()->getLocale()) === 'bn' ? BanglaDigits::toBangla($label) : $label;
    }

    /** A count in the reader's digits. */
    public static function number(int $number, ?string $locale = null): string
    {
        return ($locale ?? app()->getLocale()) === 'bn' ? BanglaDigits::toBangla((string) $number) : (string) $number;
    }

    /** A local calendar date for lists: "Sat, 27 Dec 2026" (Bangla month, day and digits in Bangla). */
    public static function date(CarbonInterface $date, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $label = $date->copy()->locale($locale)->translatedFormat('D, j M Y');

        return $locale === 'bn' ? BanglaDigits::toBangla($label) : $label;
    }

    /**
     * Weekly hours in one line per distinct time: "Sat, Mon, Wed · 5:00 PM – 9:00 PM".
     *
     * @param  iterable<ChamberSchedule>  $schedules
     * @return list<string>
     */
    public static function summary(iterable $schedules): array
    {
        $byTime = [];

        foreach ($schedules as $schedule) {
            $byTime[$schedule->start_time.'-'.$schedule->end_time][] = $schedule->weekday;
        }

        ksort($byTime);
        $lines = [];

        foreach ($byTime as $time => $weekdays) {
            [$start, $end] = explode('-', $time);
            $days = array_values(array_filter(self::DISPLAY_ORDER, fn (int $day) => in_array($day, $weekdays, true)));
            $lines[] = implode(', ', array_map(fn (int $day) => __('app.weekdays.short.'.$day), $days))
                .' · '.self::time($start).' – '.self::time($end);
        }

        return $lines;
    }
}
