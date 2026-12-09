<?php

/** Re-evaluates config/security.php with a given APP_ENV and OTP cap. */
function securityConfigFor(string $environment, string $perIp): array
{
    $saved = [$_SERVER['APP_ENV'] ?? null, $_ENV['APP_ENV'] ?? null, $_SERVER['SECURITY_OTP_SENDS_PER_HOUR_PER_IP'] ?? null, $_ENV['SECURITY_OTP_SENDS_PER_HOUR_PER_IP'] ?? null];
    $_SERVER['APP_ENV'] = $_ENV['APP_ENV'] = $environment;
    $_SERVER['SECURITY_OTP_SENDS_PER_HOUR_PER_IP'] = $_ENV['SECURITY_OTP_SENDS_PER_HOUR_PER_IP'] = $perIp;

    try {
        return require __DIR__.'/../../config/security.php';
    } finally {
        [$_SERVER['APP_ENV'], $_ENV['APP_ENV'], $_SERVER['SECURITY_OTP_SENDS_PER_HOUR_PER_IP'], $_ENV['SECURITY_OTP_SENDS_PER_HOUR_PER_IP']] = $saved;
    }
}

it('never raises the per-IP SMS code cap above 5 outside local, testing and e2e', function (string $environment, int $expected) {
    expect(securityConfigFor($environment, '120')['otp_sends_per_hour_per_ip'])->toBe($expected);
})->with([
    ['production', 5],
    ['staging', 5],
    ['local', 120],
    ['testing', 120],
    ['e2e', 120],
]);

it('lets any environment lower it', function () {
    expect(securityConfigFor('production', '2')['otp_sends_per_hour_per_ip'])->toBe(2);
});
