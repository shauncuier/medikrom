<?php

return [

    /*
    |--------------------------------------------------------------------------
    | SMS
    |--------------------------------------------------------------------------
    |
    | Only the "log" driver exists until the SMS provider is chosen (D5). It is the only driver
    | allowed in local, testing and e2e. The sender id is a BTRC-approved masked name, or null to
    | use the provider's non-masked number.
    |
    */

    'sms' => [
        'driver' => env('SMS_DRIVER', 'log'),
        'sender_id' => env('SMS_SENDER_ID'),
    ],

];
