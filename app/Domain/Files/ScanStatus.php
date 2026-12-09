<?php

namespace App\Domain\Files;

enum ScanStatus: string
{
    case Clean = 'clean';
    case Infected = 'infected';
    case Failed = 'scan_error';
}
