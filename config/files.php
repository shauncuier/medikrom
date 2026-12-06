<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Sensitive upload storage
    |--------------------------------------------------------------------------
    |
    | Uploads go to a private disk only; they are served through short-lived
    | signed URLs that re-check authorization. Never point this at "public".
    |
    */

    'disk' => env('FILES_DISK', 'private'),

    'max_kilobytes' => (int) env('FILES_MAX_KILOBYTES', 5120),

    /*
    |--------------------------------------------------------------------------
    | Virus scanner
    |--------------------------------------------------------------------------
    |
    | "clamav" in production, "fake" in tests. "none" is accepted only in
    | local, testing and e2e: anywhere else every upload is refused.
    |
    */

    'scanner' => env('FILES_SCANNER', 'none'),

    'clamav' => [
        // A unix socket path wins over host/port when set.
        'socket' => env('FILES_CLAMAV_SOCKET'),
        'host' => env('FILES_CLAMAV_HOST', '127.0.0.1'),
        'port' => (int) env('FILES_CLAMAV_PORT', 3310),
        'timeout' => (float) env('FILES_CLAMAV_TIMEOUT', 10),
    ],

];
