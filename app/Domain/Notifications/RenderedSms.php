<?php

namespace App\Domain\Notifications;

final readonly class RenderedSms
{
    public function __construct(
        public string $body,
        public int $segments,
    ) {}
}
