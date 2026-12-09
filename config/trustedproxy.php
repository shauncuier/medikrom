<?php

/*
|--------------------------------------------------------------------------
| Trusted proxies
|--------------------------------------------------------------------------
|
| Read by Laravel's TrustProxies middleware on every request. TRUSTED_PROXIES is a comma-separated
| list of load balancer / reverse proxy addresses (or "*" for whichever address calls the app).
| Unset or empty trusts none, so X-Forwarded-For cannot spoof the client IP used by the sign-in,
| sign-up and OTP limiters and by audit ip_hash. An empty array (not null) also stops Laravel from
| trusting every caller on Forge, Vapor or Cloud by default.
|
| This is config rather than `$middleware->trustProxies(at: ...)` in bootstrap/app.php because that
| callback runs before .env is loaded.
|
*/

$proxies = trim((string) env('TRUSTED_PROXIES', ''));

return [

    'proxies' => $proxies === '' ? [] : $proxies,

];
