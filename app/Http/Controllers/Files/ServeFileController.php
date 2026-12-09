<?php

namespace App\Http\Controllers\Files;

use App\Domain\Audit\Audit;
use App\Domain\Audit\AuditAction;
use App\Domain\Files\FileAsset;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Serves a stored file behind a signed, short-lived URL (Files::temporaryUrl). The signature only
 * proves the link was issued; authorization is checked again on every request.
 */
final class ServeFileController extends Controller
{
    public function __invoke(FileAsset $file): StreamedResponse
    {
        Gate::authorize('view', $file);

        $disk = Storage::disk($file->disk);
        abort_unless($disk->exists($file->path), 404);

        if ($file->purpose->auditsViews()) {
            Audit::record(AuditAction::FileViewed, $file, ['purpose' => $file->purpose->value], workspace: $file->workspace());
        }

        $response = $disk->response($file->path, $file->downloadName(), [
            'Content-Type' => $file->mime,
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "sandbox; default-src 'none'",
            'Cache-Control' => 'private, no-store',
        ]);

        $response->headers->set('Content-Disposition', 'inline; filename="'.$file->downloadName().'"');

        return $response;
    }
}
