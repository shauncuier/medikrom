<?php

namespace App\Domain\Files;

use App\Domain\Files\Scanners\NoneScanner;
use GdImage;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Re-encodes uploaded images with GD so EXIF (including GPS) and any trailing payload are dropped,
 * and bakes the EXIF orientation into the pixels.
 */
final class ImageSanitizer
{
    private const JPEG_QUALITY = 90;

    private const MAX_PIXELS = 40_000_000;

    private const MAX_SIDE = 10_000;

    /**
     * @return string|null re-encoded bytes, or null when the file is not an image (or GD is unavailable in local/testing/e2e)
     *
     * @throws ValidationException when the bytes do not decode, are oversized, cannot be re-encoded, or GD is missing outside local/testing/e2e
     */
    public static function sanitize(string $path, string $mime): ?string
    {
        if (! str_starts_with($mime, 'image/')) {
            return null;
        }

        if (! self::available($mime)) {
            if (! app()->environment(NoneScanner::ENVIRONMENTS)) {
                Log::critical('files.reencode_unavailable', ['mime' => $mime]);

                throw ValidationException::withMessages([Files::FIELD => __('files.unavailable')]);
            }

            Log::notice('files.reencode_skipped', ['mime' => $mime]);

            return null;
        }

        self::assertDimensionsAllowed($path);

        $bytes = file_get_contents($path);
        $image = $bytes === false ? false : @imagecreatefromstring($bytes);

        if ($image === false) {
            throw ValidationException::withMessages([Files::FIELD => __('files.invalid')]);
        }

        if ($mime === 'image/jpeg') {
            $image = self::orient($image, self::orientation($path));
        }

        $encoded = self::encode($image, $mime);

        if ($encoded === '') {
            throw ValidationException::withMessages([Files::FIELD => __('files.invalid')]);
        }

        return $encoded;
    }

    /** @throws ValidationException before GD allocates memory for a decompression bomb */
    private static function assertDimensionsAllowed(string $path): void
    {
        $size = @getimagesize($path);

        if ($size === false) {
            throw ValidationException::withMessages([Files::FIELD => __('files.invalid')]);
        }

        if ($size[0] > self::MAX_SIDE || $size[1] > self::MAX_SIDE || $size[0] * $size[1] > self::MAX_PIXELS) {
            throw ValidationException::withMessages([Files::FIELD => __('files.image_too_large')]);
        }
    }

    private static function available(string $mime): bool
    {
        return extension_loaded('gd') && match ($mime) {
            'image/jpeg' => function_exists('imagejpeg'),
            'image/png' => function_exists('imagepng'),
            'image/webp' => function_exists('imagewebp'),
            default => false,
        };
    }

    private static function orientation(string $path): int
    {
        if (! function_exists('exif_read_data')) {
            return 1;
        }

        $exif = @exif_read_data($path);

        return is_array($exif) && isset($exif['Orientation']) && is_int($exif['Orientation']) ? $exif['Orientation'] : 1;
    }

    private static function orient(GdImage $image, int $orientation): GdImage
    {
        if (in_array($orientation, [2, 4, 5, 7], true)) {
            imageflip($image, $orientation === 4 ? IMG_FLIP_VERTICAL : IMG_FLIP_HORIZONTAL);
        }

        // imagerotate turns counter-clockwise; 5 and 7 are a horizontal flip followed by a quarter turn.
        $angle = match ($orientation) {
            3 => 180,
            6, 7 => 270,
            5, 8 => 90,
            default => 0,
        };

        if ($angle === 0) {
            return $image;
        }

        $rotated = imagerotate($image, $angle, 0);

        return $rotated === false ? $image : $rotated;
    }

    /** @return string the encoded bytes, or '' when the encoder failed */
    private static function encode(GdImage $image, string $mime): string
    {
        imagesavealpha($image, true);
        ob_start();

        try {
            $ok = match ($mime) {
                'image/png' => imagepng($image),
                'image/webp' => imagewebp($image),
                default => imagejpeg($image, null, self::JPEG_QUALITY),
            };
        } finally {
            $bytes = (string) ob_get_clean();
        }

        return $ok ? $bytes : '';
    }
}
