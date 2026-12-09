<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Authentication Language Lines
    |--------------------------------------------------------------------------
    |
    | The following language lines are used during authentication for various
    | messages that we need to display to the user. You are free to modify
    | these language lines according to your application's requirements.
    |
    */

    'failed' => 'These credentials do not match our records.',
    'password' => 'The provided password is incorrect.',
    'throttle' => 'Too many login attempts. Please try again in :seconds seconds.',

    // Identity (SPEC-identity). Same words for every "no such account" case: no enumeration.
    'locked' => 'Too many failed attempts. Try again in :minutes minutes or reset your password.',
    'identifier_invalid' => 'Enter a Bangladeshi mobile number (01XXXXXXXXX) or an email address.',
    'already_registered' => 'That number or email is already registered. Sign in or reset your password.',
    'phone_invalid' => 'Enter a Bangladeshi mobile number, like 01712345678.',
    'mfa_required' => 'Turn on two-factor authentication or add a passkey to continue.',
    'unverified' => 'Verify your mobile number or email to continue.',
    'verify_phone_first' => 'Verify your mobile number before adding an email.',

    'otp' => [
        'format' => 'Enter the :length-digit code from the SMS.',
        'invalid' => 'That code is not right. Check the SMS and try again.',
        'expired' => 'This code has expired. Ask for a new code.',
        'too_many_attempts' => 'Too many wrong codes. Ask for a new code.',
        'throttled' => 'Too many tries from this network. Wait a few minutes and try again.',
        'resend_wait' => 'Please wait :seconds seconds before asking for a new code.',
        'too_many_sends' => 'Too many codes asked for. Try again in :minutes minutes.',
    ],

    'reset_phone' => [
        'sent' => 'If that number has an account, we have sent it a 6-digit code.',
        'done' => 'Your password has been changed. Sign in with the new password.',
    ],

    'sessions' => [
        'revoked_one' => 'That device has been signed out.',
        'revoked_others' => 'All other devices have been signed out.',
    ],

];
