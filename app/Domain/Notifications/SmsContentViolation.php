<?php

namespace App\Domain\Notifications;

use LogicException;

/**
 * A template or event breaks the SMS rules (spec rule 4). A bug: fix the template or the event.
 */
final class SmsContentViolation extends LogicException
{
    public static function missingTemplate(string $event, string $locale): self
    {
        return new self("Event [{$event}] has no SMS template in [{$locale}].");
    }

    public static function notSmsSafe(string $event, string $variable): self
    {
        return new self("Event [{$event}] SMS uses [{$variable}], which is not declared SMS-safe.");
    }

    public static function tooLong(string $event, string $locale, int $segments, int $allowed): self
    {
        return new self("Event [{$event}] SMS in [{$locale}] needs {$segments} segment(s); {$allowed} allowed.");
    }

    public static function requiredVariableDropped(string $event, string $variable): self
    {
        return new self("Event [{$event}] SMS is too long and truncating would drop a required {$variable}; shorten the template.");
    }
}
