<?php

namespace App\Domain\Tenancy;

use Illuminate\Support\Facades\Log;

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
        // TODO(Phase 8): write to the audit table instead of the log.
        Log::info('tenancy.system', ['caller' => self::caller()]);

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
                return $frame['class'].'::'.$frame['function'];
            }
        }

        $origin = $frames[1] ?? [];

        return ($origin['file'] ?? 'unknown').':'.($origin['line'] ?? 0);
    }
}
