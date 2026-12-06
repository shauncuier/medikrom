<?php

namespace App\Domain\Files;

interface FileScanner
{
    /** Short driver code recorded on file_assets.scanner and in audit metadata. */
    public function name(): string;

    public function scan(string $path): ScanResult;
}
