<?php

use App\Http\Middleware\WarnUntrustedForwarding;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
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

function forwardedRequestIn(string $environment, array $headers = ['X-Forwarded-For' => '203.0.113.9']): void
{
    app()->detectEnvironment(fn () => $environment);
    $request = Request::create('/');
    foreach ($headers as $name => $value) {
        $request->headers->set($name, $value);
    }

    app(WarnUntrustedForwarding::class)->handle($request, fn () => response('ok'));
}

test('production logs a critical message at most once an hour when a proxy forwards but none is trusted', function () {
    Log::spy();

    forwardedRequestIn('production');
    forwardedRequestIn('production');

    Log::shouldHaveReceived('critical')->once()->withArgs(fn (string $message) => str_contains($message, 'TRUSTED_PROXIES')
        && ! str_contains($message, '203.0.113.9'));

    $this->travel(61)->minutes();
    forwardedRequestIn('production');
    Log::shouldHaveReceived('critical')->twice();
});

test('nothing is logged with trusted proxies, without forwarding or outside production', function (Closure $arrange) {
    Log::spy();

    $arrange();

    Log::shouldNotHaveReceived('critical');
})->with([
    'proxies configured' => fn () => [config(['trustedproxy.proxies' => '10.0.0.1']), forwardedRequestIn('production')],
    'no forwarded header' => fn () => forwardedRequestIn('production', []),
    'local' => fn () => forwardedRequestIn('local'),
]);

test('the warning runs on every request', function () {
    expect(app(Kernel::class)->hasMiddleware(WarnUntrustedForwarding::class))->toBeTrue();
});
