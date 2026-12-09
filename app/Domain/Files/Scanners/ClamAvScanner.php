<?php

namespace App\Domain\Files\Scanners;

use App\Domain\Files\FileScanner;
use App\Domain\Files\ScanResult;
use Closure;
use Illuminate\Support\Facades\Log;

/**
 * Streams a file to clamd with the INSTREAM command. Any transport problem, timeout or
 * unexpected reply is a failed scan, which Files::store treats as a rejection (fail closed).
 */
final class ClamAvScanner implements FileScanner
{
    /** @var Closure(): (resource|false) */
    private Closure $connect;

    /** One wall-clock deadline for the whole exchange: blocking socket timeouts do not bound writes. */
    private float $deadline = 0.0;

    /**
     * @param  string  $address  e.g. unix:///var/run/clamav/clamd.ctl or tcp://127.0.0.1:3310
     * @param  (Closure(): (resource|false))|null  $connect  opens the stream; tests pass one end of a socket pair
     */
    public function __construct(
        private readonly string $address,
        private readonly float $timeoutSeconds = 10.0,
        ?Closure $connect = null,
        private readonly int $chunkBytes = 8192,
    ) {
        $this->connect = $connect ?? fn () => @stream_socket_client($this->address, $errno, $error, $this->timeoutSeconds);
    }

    public function name(): string
    {
        return 'clamav';
    }

    public function isReal(): bool
    {
        return true;
    }

    public function scan(string $path): ScanResult
    {
        $file = @fopen($path, 'rb');

        if ($file === false) {
            return ScanResult::failed();
        }

        $socket = ($this->connect)();

        if ($socket === false) {
            fclose($file);
            Log::warning('files.scan_unavailable', ['scanner' => $this->name()]);

            return ScanResult::failed();
        }

        try {
            $result = $this->instream($socket, $file);
        } finally {
            fclose($file);
            fclose($socket);
        }

        if ($result === null) {
            Log::warning('files.scan_failed', ['scanner' => $this->name()]);

            return ScanResult::failed();
        }

        return $result;
    }

    public static function parse(string $reply): ScanResult
    {
        if ($reply === 'stream: OK') {
            return ScanResult::clean();
        }

        if (preg_match('/^stream: (.+) FOUND$/D', $reply, $match) === 1) {
            return ScanResult::infected($match[1]);
        }

        return ScanResult::failed();
    }

    /**
     * @param  resource  $socket
     * @param  resource  $file
     */
    private function instream($socket, $file): ?ScanResult
    {
        $this->deadline = microtime(true) + $this->timeoutSeconds;
        stream_set_blocking($socket, false);

        if (! $this->write($socket, "zINSTREAM\0")) {
            return null;
        }

        while (! feof($file)) {
            $chunk = fread($file, max(1, $this->chunkBytes));

            if ($chunk === false) {
                return null;
            }

            if ($chunk !== '' && ! $this->write($socket, pack('N', strlen($chunk)).$chunk)) {
                return null;
            }
        }

        if (! $this->write($socket, pack('N', 0))) {
            return null;
        }

        $reply = $this->readReply($socket);

        return $reply === null ? null : self::parse($reply);
    }

    /** @param  resource  $socket */
    private function write($socket, string $bytes): bool
    {
        while ($bytes !== '') {
            if (! $this->waitFor($socket, writing: true)) {
                return false;
            }

            $written = @fwrite($socket, $bytes);

            if ($written === false) {
                return false;
            }

            $bytes = substr($bytes, $written);
        }

        return true;
    }

    /** @param  resource  $socket */
    private function readReply($socket): ?string
    {
        $reply = '';

        while (! str_contains($reply, "\0")) {
            if (! $this->waitFor($socket, writing: false)) {
                return null;
            }

            $read = @fread($socket, 1024);

            if ($read === false || ($read === '' && feof($socket))) {
                break;
            }

            $reply .= $read;
        }

        $line = trim(str_contains($reply, "\0") ? (string) strstr($reply, "\0", true) : $reply);

        return $line === '' ? null : $line;
    }

    /** @param  resource  $socket */
    private function waitFor($socket, bool $writing): bool
    {
        $remaining = $this->deadline - microtime(true);

        if ($remaining <= 0) {
            return false;
        }

        $read = $writing ? null : [$socket];
        $write = $writing ? [$socket] : null;
        $except = null;
        $seconds = (int) $remaining;

        return (int) @stream_select($read, $write, $except, $seconds, (int) (($remaining - $seconds) * 1_000_000)) > 0;
    }
}
