<?php

namespace App\Http\Controllers\Files;

use App\Domain\Files\FileAsset;
use App\Domain\Files\Files;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Gate;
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

        return Files::response($file);
    }
}
