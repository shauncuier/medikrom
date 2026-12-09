<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::get('/_test/client-ip', fn (Request $request) => $request->ip());
});

function clientIpVia(string $remoteAddress): string
{
    return (string) test()->withServerVariables(['REMOTE_ADDR' => $remoteAddress])
        ->withHeader('X-Forwarded-For', '203.0.113.9')
        ->get('/_test/client-ip')
        ->getContent();
}

test('TRUSTED_PROXIES is read into the trusted proxy config, empty meaning none', function (?string $value, string|array $expected) {
    $_SERVER['TRUSTED_PROXIES'] = $value;

    try {
        expect((require config_path('trustedproxy.php'))['proxies'])->toBe($expected);
    } finally {
        unset($_SERVER['TRUSTED_PROXIES']);
    }
})->with([
    'unset' => [null, []],
    'empty' => ['', []],
    'list' => ['10.0.0.1, 10.0.0.2', '10.0.0.1, 10.0.0.2'],
]);

test('by default a forwarded client IP is not trusted', function () {
    expect(clientIpVia('10.0.0.1'))->toBe('10.0.0.1');
});

test('a configured proxy may forward the client IP', function () {
    config(['trustedproxy.proxies' => '10.0.0.1']);

    expect(clientIpVia('10.0.0.1'))->toBe('203.0.113.9')
        ->and(clientIpVia('10.0.0.2'))->toBe('10.0.0.2');
});
