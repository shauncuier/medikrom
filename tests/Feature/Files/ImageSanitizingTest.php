<?php

use App\Domain\Files\FilePurpose;
use App\Domain\Files\Files;
use App\Domain\Files\ImageSanitizer;
use App\Domain\Files\Scanners\FakeScanner;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\Fixtures\Uploads;

beforeEach(function () {
    if (! extension_loaded('gd') || ! function_exists('exif_read_data')) {
        $this->markTestSkipped('Re-encoding needs GD and reading EXIF needs the exif extension.');
    }

    Storage::fake('private');
});

/** @return array<string, mixed> */
function exifOf(string $bytes): array
{
    $path = tempnam(sys_get_temp_dir(), 'exif');
    file_put_contents($path, $bytes);

    return @exif_read_data($path) ?: [];
}

it('strips GPS EXIF from a stored JPEG', function () {
    $upload = Uploads::jpegWithGps();
    expect(exifOf((string) file_get_contents($upload->getRealPath())))->toHaveKey('GPSLatitude');

    $asset = Files::store($upload, FilePurpose::DoctorPhoto);
    $stored = (string) Storage::disk('private')->get($asset->path);

    expect(exifOf($stored))->not->toHaveKey('GPSLatitude')
        ->and($stored)->not->toContain("Exif\0\0")
        ->and($asset->mime)->toBe('image/jpeg')
        ->and($asset->sha256)->toBe(hash('sha256', $stored));
});

it('bakes the EXIF orientation into the pixels', function () {
    $asset = Files::store(Uploads::jpegWithGps(width: 40, height: 20, orientation: 6), FilePurpose::DoctorPhoto);

    $size = getimagesizefromstring((string) Storage::disk('private')->get($asset->path));

    expect([$size[0], $size[1]])->toBe([20, 40]);
});

it('drops bytes appended after the image', function () {
    $upload = Uploads::jpeg();
    file_put_contents($upload->getRealPath(), '<?php echo "hidden"; ?>', FILE_APPEND);

    $asset = Files::store($upload, FilePurpose::DoctorPhoto);

    expect(Storage::disk('private')->get($asset->path))->not->toContain('hidden');
});

it('keeps PNG signatures as PNG', function () {
    $asset = Files::store(Uploads::png(), FilePurpose::DoctorSignature);

    expect(getimagesizefromstring((string) Storage::disk('private')->get($asset->path))['mime'])->toBe('image/png');
});

it('rejects a file that sniffs as an image but does not decode', function () {
    $upload = Uploads::file("\xFF\xD8\xFF\xE0".str_repeat("\x00", 64), 'broken.jpg', 'image/jpeg');

    expect(fn () => Files::store($upload, FilePurpose::DoctorPhoto))->toThrow(ValidationException::class)
        ->and(Storage::disk('private')->allFiles())->toBe([]);
});

it('leaves non-images to be stored as-is', function () {
    expect(ImageSanitizer::sanitize(Uploads::pdf()->getRealPath(), 'application/pdf'))->toBeNull();
});

it('scans the original upload before re-encoding it', function () {
    $upload = Uploads::jpeg();
    file_put_contents($upload->getRealPath(), FakeScanner::EICAR, FILE_APPEND);

    expect(fn () => Files::store($upload, FilePurpose::DoctorPhoto))->toThrow(ValidationException::class)
        ->and(Storage::disk('private')->allFiles())->toBe([]);
});

/** A PNG header that declares the given size; getimagesize() reads only this. */
function pngDeclaring(int $width, int $height): string
{
    $ihdr = pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0);

    return "\x89PNG\r\n\x1a\n".pack('N', 13).'IHDR'.$ihdr.pack('N', crc32('IHDR'.$ihdr));
}

it('rejects images that decode into too many pixels', function (int $width, int $height) {
    $path = tempnam(sys_get_temp_dir(), 'bomb');
    file_put_contents($path, pngDeclaring($width, $height));

    try {
        ImageSanitizer::sanitize($path, 'image/png');
        $this->fail('Expected the image to be rejected.');
    } catch (ValidationException $e) {
        expect($e->errors()[Files::FIELD][0])->toBe(__('files.image_too_large'));
    }
})->with([
    'over 40 megapixels' => [7000, 7000],
    'over 10,000 px wide' => [10_001, 10],
    'over 10,000 px tall' => [10, 10_001],
]);

it('has the oversize message in both languages', function () {
    expect(__('files.image_too_large', [], 'en'))->not->toBe('files.image_too_large')
        ->and(__('files.image_too_large', [], 'bn'))->not->toBe('files.image_too_large');
});

it('refuses to store an image unchanged when GD cannot re-encode it outside local, testing and e2e', function () {
    app()->detectEnvironment(fn () => 'production');

    expect(fn () => ImageSanitizer::sanitize(Uploads::png()->getRealPath(), 'image/gif'))->toThrow(ValidationException::class);
});
