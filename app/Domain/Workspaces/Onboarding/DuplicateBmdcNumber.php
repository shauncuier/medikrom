<?php

namespace App\Domain\Workspaces\Onboarding;

use App\Domain\Doctors\Models\DoctorProfile;
use RuntimeException;

final class DuplicateBmdcNumber extends RuntimeException
{
    public function __construct(public readonly DoctorProfile $existing)
    {
        parent::__construct('This BMDC number is already registered.');
    }
}
