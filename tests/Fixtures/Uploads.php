<?php

namespace Tests\Fixtures;

use Illuminate\Http\UploadedFile;

/**
 * Real files on disk (not UploadedFile::fake(), whose MIME type follows the extension) so the
 * MIME sniffing, scanning and re-encoding run against actual bytes.
 */
final class Uploads
{
    /**
     * @param  positive-int  $width
     * @param  positive-int  $height
     */
    public static function jpeg(int $width = 40, int $height = 20, string $name = 'photo.jpg'): UploadedFile
    {
        return self::file(self::jpegBytes($width, $height), $name, 'image/jpeg');
    }

    public static function png(string $name = 'signature.png'): UploadedFile
    {
        $image = imagecreatetruecolor(20, 10);
        ob_start();
        imagepng($image);

        return self::file((string) ob_get_clean(), $name, 'image/png');
    }

    public static function pdf(string $name = 'certificate.pdf', int $padTo = 0): UploadedFile
    {
        $bytes = "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\ntrailer << /Root 1 0 R >>\n%%EOF\n";

        return self::file(str_pad($bytes, $padTo, ' '), $name, 'application/pdf');
    }

    /** A Windows executable renamed to look like a photo. */
    public static function renamedExe(string $name = 'photo.jpg'): UploadedFile
    {
        $bytes = "MZ\x90\x00\x03\x00\x00\x00\x04\x00\x00\x00\xFF\xFF\x00\x00".str_repeat("\x00", 44).pack('V', 64)
            ."PE\x00\x00".str_repeat("\x00", 200);

        return self::file($bytes, $name, 'image/jpeg');
    }

    /**
     * A JPEG whose EXIF block carries GPS coordinates and the given orientation.
     *
     * @param  positive-int  $width
     * @param  positive-int  $height
     */
    public static function jpegWithGps(int $width = 40, int $height = 20, int $orientation = 1): UploadedFile
    {
        $jpeg = self::jpegBytes($width, $height);
        $app1 = "Exif\0\0".self::tiffWithGps($orientation);
        $segment = "\xFF\xE1".pack('n', strlen($app1) + 2).$app1;

        return self::file(substr($jpeg, 0, 2).$segment.substr($jpeg, 2), 'gps.jpg', 'image/jpeg');
    }

    public static function file(string $bytes, string $name, string $clientMime): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'upload');
        file_put_contents($path, $bytes);

        return new UploadedFile($path, $name, $clientMime, null, true);
    }

    /**
     * @param  positive-int  $width
     * @param  positive-int  $height
     */
    private static function jpegBytes(int $width, int $height): string
    {
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, (int) imagecolorallocate($image, 200, 30, 30));
        ob_start();
        imagejpeg($image);

        return (string) ob_get_clean();
    }

    /** Little-endian TIFF: IFD0 (Orientation, GPS pointer) -> GPS IFD (latitude ref + latitude). */
    private static function tiffWithGps(int $orientation): string
    {
        $entry = fn (int $tag, int $type, int $count, string $value) => pack('vvV', $tag, $type, $count).str_pad($value, 4, "\0");

        $ifd0 = pack('v', 2)
            .$entry(0x0112, 3, 1, pack('v', $orientation))
            .$entry(0x8825, 4, 1, pack('V', 38))
            .pack('V', 0);

        $gps = pack('v', 2)
            .$entry(0x0001, 2, 2, "N\0")
            .$entry(0x0002, 5, 3, pack('V', 68))
            .pack('V', 0);

        $latitude = pack('VVVVVV', 23, 1, 48, 1, 0, 1);

        return "II*\0".pack('V', 8).$ifd0.$gps.$latitude;
    }
}
