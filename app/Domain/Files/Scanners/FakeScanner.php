<?php

namespace App\Domain\Files\Scanners;

use App\Domain\Files\FileScanner;
use App\Domain\Files\ScanResult;

/**
 * Test driver: flags files containing the EICAR test string, or fails every scan when built failing.
 */
final class FakeScanner implements FileScanner
{
    public const EICAR = 'X5O!P%@AP[4\PZX54(P^)7CC)7}$EICAR-STANDARD-ANTIVIRUS-TEST-FILE!$H+H*';

    public const SIGNATURE = 'Eicar-Test-Signature';

    public function __construct(private readonly bool $failing = false) {}

    public function name(): string
    {
        return 'fake';
    }

    public function isReal(): bool
    {
        return false;
    }

    public function scan(string $path): ScanResult
    {
        $contents = @file_get_contents($path);

        if ($this->failing || $contents === false) {
            return ScanResult::failed();
        }

        return str_contains($contents, self::EICAR) ? ScanResult::infected(self::SIGNATURE) : ScanResult::clean();
    }
}
