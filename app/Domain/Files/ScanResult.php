<?php

namespace App\Domain\Files;

final readonly class ScanResult
{
    private function __construct(
        public ScanStatus $status,
        public ?string $signature = null,
    ) {}

    public static function clean(): self
    {
        return new self(ScanStatus::Clean);
    }

    public static function infected(string $signature): self
    {
        return new self(ScanStatus::Infected, $signature);
    }

    public static function failed(): self
    {
        return new self(ScanStatus::Failed);
    }

    public function isClean(): bool
    {
        return $this->status === ScanStatus::Clean;
    }
}
