<?php

namespace App\Domain\Files\Scanners;

use App\Domain\Files\FileScanner;
use App\Domain\Files\ScanResult;

/**
 * No scanning at all. Files::store refuses to run with it outside these environments.
 */
final class NoneScanner implements FileScanner
{
    public const ENVIRONMENTS = ['local', 'testing', 'e2e'];

    public function name(): string
    {
        return 'none';
    }

    public function isReal(): bool
    {
        return false;
    }

    public function scan(string $path): ScanResult
    {
        return ScanResult::clean();
    }
}
