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

    /*
    |--------------------------------------------------------------------------
    | SMS codes per IP address per hour
    |--------------------------------------------------------------------------
    |
    | Across every number, sign-up and password reset. The Playwright suite signs up many phone
    | accounts from 127.0.0.1 (doctors and invited assistants) and raises it there only: outside
    | local, testing and e2e it can be lowered but never raised above 5.
    |
    */

    'otp_sends_per_hour_per_ip' => in_array(env('APP_ENV'), ['local', 'testing', 'e2e'], true)
        ? (int) env('SECURITY_OTP_SENDS_PER_HOUR_PER_IP', 5)
        : min(5, (int) env('SECURITY_OTP_SENDS_PER_HOUR_PER_IP', 5)),

    /*
    |--------------------------------------------------------------------------
    | Workspace invitations per day
    |--------------------------------------------------------------------------
    |
    | On top of 10 an hour per workspace (App\Domain\Workspaces\Invitations\InviteMember). The
    | per-recipient cap counts sends to one number or email across every workspace, resends included.
    |
    */

    'invites_per_recipient_per_day' => (int) env('SECURITY_INVITES_PER_RECIPIENT_PER_DAY', 3),

    'invites_per_workspace_per_day' => (int) env('SECURITY_INVITES_PER_WORKSPACE_PER_DAY', 20),

];
