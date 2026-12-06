<?php

namespace App\Support\Http;

use RuntimeException;

/** Rendered as the API error envelope by the exception handler in bootstrap/app.php. */
class ApiException extends RuntimeException
{
    /** @param  array<string, mixed>  $details */
    public function __construct(
        public readonly ErrorCode $errorCode,
        public readonly int $status,
        ?string $message = null,
        public readonly array $details = [],
    ) {
        parent::__construct($message ?? $errorCode->defaultMessage());
    }
}
