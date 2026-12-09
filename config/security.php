<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Require MFA for staff
    |--------------------------------------------------------------------------
    |
    | When on, anyone with a workspace membership or a DOCTOR / SUPER_ADMIN platform role must
    | confirm two-factor authentication or add a passkey before using the app. Unset means on in
    | production and off everywhere else (see App\Domain\Auth\StaffMfa::required()).
    |
    */

    'require_mfa_for_staff' => env('SECURITY_REQUIRE_MFA_FOR_STAFF'),

    /*
    |--------------------------------------------------------------------------
    | Sign-in attempts per IP address per minute
    |--------------------------------------------------------------------------
    |
    | Fortify's login limiter (SPEC-identity: 10). Per-account guessing is stopped by the lockout.
    | The Playwright suite signs in many times a minute from one address and raises it there only.
    |
    */

    'login_attempts_per_minute' => (int) env('SECURITY_LOGIN_ATTEMPTS_PER_MINUTE', 10),

    /*
    |--------------------------------------------------------------------------
    | Sign-ups per IP address per minute
    |--------------------------------------------------------------------------
    |
    | The `register` limiter on the sign-up POST (App\Http\Middleware\ThrottleRegistration).
    | The Playwright suite signs up many times a minute from one address and raises it there only.
    |
    */

    'register_attempts_per_minute' => (int) env('SECURITY_REGISTER_ATTEMPTS_PER_MINUTE', 5),

    /*
    |--------------------------------------------------------------------------
    | SMS codes per number per day
    |--------------------------------------------------------------------------
    |
    | On top of the 60-second resend wait and 5 codes an hour per number and per IP address
    | (App\Domain\Auth\Otp\OtpService), across sign-up and password reset.
    |
    */

    'otp_sends_per_day_per_number' => (int) env('SECURITY_OTP_SENDS_PER_DAY', 10),

];
