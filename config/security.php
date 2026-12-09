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

];
