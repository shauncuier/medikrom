<?php

namespace App\Domain\Tenancy;

use App\Domain\Audit\Audit;
use App\Domain\Audit\AuditAction;
use App\Domain\Audit\AuditMetadata;

final class Tenancy
{
    /**
     * Run the callback with tenant scoping disabled.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public static function system(callable $callback): mixed
    {
        Audit::record(AuditAction::TenancySystem, null, ['caller' => self::caller()]);

        $context = app(TenantContext::class);
        $previous = $context->swapSystemMode(true);

        try {
            return $callback();
        } finally {
            $context->swapSystemMode($previous);
        }
    }

    private static function caller(): string
    {
        $frames = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 4);

        foreach ($frames as $frame) {
            if (isset($frame['class']) && $frame['class'] !== self::class) {
                return self::allowed(self::className($frame['class']).'::'.$frame['function']);
            }
        }

        $origin = $frames[1] ?? [];

        return self::allowed(basename($origin['file'] ?? 'unknown').':'.($origin['line'] ?? 0));
    }

    /** Anonymous class names embed a filesystem path after "@anonymous"; cut it off; "@" is not an allowed metadata character, so it becomes "-anonymous". */
    private static function className(string $class): string
    {
        $position = strpos($class, '@anonymous');

        return $position === false ? $class : class_basename(substr($class, 0, $position)).'-anonymous';
    }

    /** Audit metadata allows identifiers only: drop closure braces and similar, keep the tail if too long. */
    private static function allowed(string $caller): string
    {
        $caller = preg_replace('/[^A-Za-z0-9_.:\\\\-]/', '', $caller) ?? '';

        return $caller === '' ? 'unknown' : substr($caller, -AuditMetadata::MAX_VALUE_LENGTH);
    }
}
