<?php

use Illuminate\Support\Facades\Log;

test('a valid incoming request id is echoed', function () {
    $this->withHeader('X-Request-Id', 'abc-12345678')->getJson('/api/v1/ping')
        ->assertHeader('X-Request-Id', 'abc-12345678');
});

test('an invalid request id is replaced with a generated one', function (string $bad) {
    $id = $this->withHeader('X-Request-Id', $bad)->getJson('/api/v1/ping')->headers->get('X-Request-Id');

    expect($id)->not->toBe($bad)->toMatch('/^[A-Za-z0-9-]{8,64}$/');
})->with(['bad id!', "abcdefgh\n", 'short', str_repeat('a', 65)]);

test('a request id is generated when none is sent, on web and api', function () {
    foreach (['/api/v1/ping', '/'] as $path) {
        expect($this->get($path)->headers->get('X-Request-Id'))->toMatch('/^[A-Za-z0-9-]{8,64}$/');
    }
});

test('error responses carry the request id too', function () {
    $this->getJson('/api/v1/nope')->assertNotFound()->assertHeader('X-Request-Id');
});

test('the request id is added to log context', function () {
    Log::spy();

    $this->withHeader('X-Request-Id', 'log-ctx-12345')->getJson('/api/v1/ping');

    Log::shouldHaveReceived('withContext')->with(['request_id' => 'log-ctx-12345'])->once();
});
