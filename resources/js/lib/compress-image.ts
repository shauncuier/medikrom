/** Images above this size are shrunk before upload (SPEC-doctor-profile: > 1.5 MB → ~1600 px). */
export const COMPRESS_ABOVE_BYTES = 1.5 * 1024 * 1024;

const MAX_SIDE = 1600;
const QUALITY = 0.85;

/**
 * Re-encodes a large JPG/PNG photo as a JPEG whose longer side is at most 1600 px. Small images,
 * PDFs and anything the browser cannot decode are returned unchanged; the server still checks and
 * re-encodes every image.
 */
export async function compressImage(file: File): Promise<File> {
    if (!file.type.startsWith('image/') || file.size <= COMPRESS_ABOVE_BYTES) {
        return file;
    }

    try {
        const bitmap = await createImageBitmap(file, {
            imageOrientation: 'from-image',
        });
        const scale = Math.min(
            1,
            MAX_SIDE / Math.max(bitmap.width, bitmap.height),
        );
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(bitmap.width * scale);
        canvas.height = Math.round(bitmap.height * scale);

        const context = canvas.getContext('2d');

        if (!context) {
            return file;
        }

        context.fillStyle = '#ffffff';
        context.fillRect(0, 0, canvas.width, canvas.height);
        context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        bitmap.close();

        const blob = await new Promise<Blob | null>((resolve) =>
            canvas.toBlob(resolve, 'image/jpeg', QUALITY),
        );

        if (!blob || blob.size >= file.size) {
            return file;
        }

        return new File([blob], file.name.replace(/\.[^.]+$/, '') + '.jpg', {
            type: 'image/jpeg',
        });
    } catch {
        return file;
    }
}
