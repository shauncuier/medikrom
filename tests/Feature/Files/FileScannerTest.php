<?php

use App\Domain\Files\FileScanner;
use App\Domain\Files\Scanners\ClamAvScanner;
use App\Domain\Files\Scanners\FakeScanner;
use App\Domain\Files\Scanners\NoneScanner;
use App\Domain\Files\ScanStatus;

/** @return array{0: resource, 1: resource} */
function clamdPair(): array
{
    $pair = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
    expect($pair)->toBeArray();

    return $pair;
}

function scratchFile(string $contents): string
{
    $path = tempnam(sys_get_temp_dir(), 'scan');
    file_put_contents($path, $contents);

    return $path;
}

/** @param  resource  $clamd */
function receivedByClamd($clamd): string
{
    stream_set_blocking($clamd, false);

    return (string) stream_get_contents($clamd);
}

it('frames the file as INSTREAM chunks ending in a zero-length chunk', function () {
    [$client, $clamd] = clamdPair();
    fwrite($clamd, "stream: OK\0");
    $contents = str_repeat('a', 1024).'tail';

    $result = (new ClamAvScanner('unix:///unused', 1, fn () => $client, chunkBytes: 1024))->scan(scratchFile($contents));

    expect($result->status)->toBe(ScanStatus::Clean)
        ->and(receivedByClamd($clamd))->toBe(
            "zINSTREAM\0"
            .pack('N', 1024).str_repeat('a', 1024)
            .pack('N', 4).'tail'
            .pack('N', 0)
        );
});

it('reports the signature clamd found', function () {
    [$client, $clamd] = clamdPair();
    fwrite($clamd, "stream: Win.Test.EICAR_HDB-1 FOUND\0");

    $result = (new ClamAvScanner('unix:///unused', 1, fn () => $client))->scan(scratchFile('x'));

    expect($result->status)->toBe(ScanStatus::Infected)
        ->and($result->signature)->toBe('Win.Test.EICAR_HDB-1');
});

it('fails the scan on a clamd error reply', function () {
    [$client, $clamd] = clamdPair();
    fwrite($clamd, "INSTREAM size limit exceeded. ERROR\0");

    expect((new ClamAvScanner('unix:///unused', 1, fn () => $client))->scan(scratchFile('x'))->status)
        ->toBe(ScanStatus::Failed);
});

it('fails the scan when clamd does not answer in time', function () {
    [$client, $clamd] = clamdPair();

    $started = microtime(true);
    $result = (new ClamAvScanner('unix:///unused', 0.2, fn () => $client))->scan(scratchFile('x'));

    expect($result->status)->toBe(ScanStatus::Failed)
        ->and(microtime(true) - $started)->toBeLessThan(2.0);
});

it('fails the scan when clamd stops reading the upload', function () {
    [$client, $clamd] = clamdPair();

    $started = microtime(true);
    $result = (new ClamAvScanner('unix:///unused', 0.3, fn () => $client))->scan(scratchFile(str_repeat('a', 2_000_000)));

    expect($result->status)->toBe(ScanStatus::Failed)
        ->and(microtime(true) - $started)->toBeLessThan(3.0);
});

it('fails the scan when clamd closes the connection without a reply', function () {
    [$client, $clamd] = clamdPair();
    fclose($clamd);

    expect((new ClamAvScanner('unix:///unused', 1, fn () => $client))->scan(scratchFile('x'))->status)
        ->toBe(ScanStatus::Failed);
});

it('fails the scan when clamd is unreachable', function () {
    $scanner = new ClamAvScanner('unix://'.sys_get_temp_dir().'/no-clamd-here.sock', 0.2);

    expect($scanner->scan(scratchFile('x'))->status)->toBe(ScanStatus::Failed);
});

it('flags the EICAR test string and can be built to fail', function () {
    expect((new FakeScanner)->scan(scratchFile('hello'))->status)->toBe(ScanStatus::Clean)
        ->and((new FakeScanner)->scan(scratchFile('a'.FakeScanner::EICAR))->status)->toBe(ScanStatus::Infected)
        ->and((new FakeScanner(failing: true))->scan(scratchFile('hello'))->status)->toBe(ScanStatus::Failed);
});

it('resolves the scanner driver from config', function (string $driver, string $class) {
    config(['files.scanner' => $driver]);

    expect(app(FileScanner::class))->toBeInstanceOf($class);
})->with([
    ['clamav', ClamAvScanner::class],
    ['fake', FakeScanner::class],
    ['none', NoneScanner::class],
]);

it('refuses an unknown scanner driver', function () {
    config(['files.scanner' => 'antivirus-of-the-week']);

    app(FileScanner::class);
})->throws(InvalidArgumentException::class);
