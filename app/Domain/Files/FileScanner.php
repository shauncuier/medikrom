<?php

namespace App\Domain\Files;

interface FileScanner
{
    /** Short driver code recorded on file_assets.scanner and in audit metadata. */
    public function name(): string;

    /** True only for a scanner that really inspects the bytes; a stand-in must never run in production. */
    public function isReal(): bool;

    public function scan(string $path): ScanResult;
}
