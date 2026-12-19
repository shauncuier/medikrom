import { toBanglaDigits } from '@/lib/i18n';
import type { Locale } from '@/types/i18n';

/** Weekdays use Carbon numbering (0 = Sunday … 6 = Saturday); the week is shown from Saturday. */
export const WEEKDAY_ORDER = [6, 0, 1, 2, 3, 4, 5] as const;

/** Every quarter hour of the day, "00:00" … "23:45". */
export const QUARTER_HOURS: string[] = Array.from({ length: 96 }, (_, i) => {
    const hour = String(Math.floor(i / 4)).padStart(2, '0');
    const minute = String((i % 4) * 15).padStart(2, '0');

    return `${hour}:${minute}`;
});

/** "17:00" → "5:00 PM" (Bangla digits in Bangla), as the server formats it. */
export function formatTime(time: string, locale: Locale): string {
    const [hour, minute] = time.split(':').map(Number);
    const label = `${hour % 12 === 0 ? 12 : hour % 12}:${String(minute).padStart(2, '0')} ${hour < 12 ? 'AM' : 'PM'}`;

    return locale === 'bn' ? toBanglaDigits(label) : label;
}

export function formatNumber(value: number, locale: Locale): string {
    return locale === 'bn' ? toBanglaDigits(value) : String(value);
}
