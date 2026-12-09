<?php

namespace App\Domain\Auth\Otp;

/**
 * Never rename or remove a case: stored rows reference these values.
 */
enum OtpPurpose: string
{
    case Signup = 'signup';
    case Reset = 'reset';
}
