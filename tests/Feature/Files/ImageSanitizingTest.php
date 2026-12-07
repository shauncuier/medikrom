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
