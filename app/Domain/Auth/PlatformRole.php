<?php

namespace App\Domain\Auth;

enum PlatformRole: string
{
    case SuperAdmin = 'SUPER_ADMIN';
    case Doctor = 'DOCTOR';
    case Patient = 'PATIENT';
}
