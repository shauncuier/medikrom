<?php

namespace App\Domain\Notifications;

/**
 * Builds an SMS body from the event's template, allowing only SMS-safe variables and the
 * event's segment limit. Over-length is a bug outside production; in production it is cut
 * before the first variable that would not fit and the event's link is appended.
 */
final class SmsContentGuard
{
    private const GSM_SINGLE = 160;

    private const GSM_PART = 153;

    private const UNICODE_SINGLE = 70;

    private const UNICODE_PART = 67;

    public static function render(MedikromNotification $notification, string $locale): RenderedSms
    {
        $event = $notification->event();
        $key = "notifications.events.{$event}.sms";
        $template = trans($key, [], $locale);

        if (! is_string($template) || $template === $key) {
            throw SmsContentViolation::missingTemplate($event, $locale);
        }

        $values = $notification->variables();
        $safe = $notification->smsVariables();
        $body = '';
        /** @var list<array{int, int}> $spans start and end of each substituted value */
        $spans = [];
        $offset = 0;

        preg_match_all('/:([a-z_]+)/', $template, $matches, PREG_OFFSET_CAPTURE);

        foreach ($matches[1] as $index => [$name, $nameOffset]) {
            if (! in_array($name, $safe, true) || ! array_key_exists($name, $values)) {
                throw SmsContentViolation::notSmsSafe($event, $name);
            }

            $placeholderOffset = $matches[0][$index][1];
            $body .= substr($template, $offset, $placeholderOffset - $offset);
            $value = preg_replace('/\s+/u', ' ', (string) $values[$name]) ?? '';
            $start = mb_strlen($body);
            $body .= $value;
            $spans[] = [$start, mb_strlen($body)];
            $offset = $placeholderOffset + strlen($name) + 1;
        }

        $body .= substr($template, $offset);
        $allowed = $notification->maxSmsSegments();
        $segments = self::segments($body);

        if ($segments <= $allowed) {
            return new RenderedSms($body, $segments);
        }

        if (! app()->isProduction()) {
            throw SmsContentViolation::tooLong($event, $locale, $segments, $allowed);
        }

        $body = self::truncate($body, $spans, $allowed, $notification->smsLink());

        return new RenderedSms($body, self::segments($body));
    }

    public static function segments(string $body): int
    {
        [$single, $part] = self::limits($body);
        $length = mb_strlen($body);

        return $length <= $single ? 1 : (int) ceil($length / $part);
    }

    /** @return array{int, int} characters in a single-segment message and in each part of a long one */
    private static function limits(string $body): array
    {
        return preg_match('/^[\x0A\x0D\x20-\x7E]*$/D', $body) === 1
            ? [self::GSM_SINGLE, self::GSM_PART]
            : [self::UNICODE_SINGLE, self::UNICODE_PART];
    }

    /** @param  list<array{int, int}>  $spans */
    private static function truncate(string $body, array $spans, int $allowed, ?string $link): string
    {
        $suffix = $link === null ? '' : ' '.$link;
        [$single, $part] = self::limits($body.$suffix);
        $cut = ($allowed === 1 ? $single : $allowed * $part) - mb_strlen($suffix);

        foreach ($spans as [$start, $end]) {
            if ($start < $cut && $end > $cut) {
                $cut = $start;
            }
        }

        return rtrim(mb_substr($body, 0, max(0, $cut))).$suffix;
    }
}
