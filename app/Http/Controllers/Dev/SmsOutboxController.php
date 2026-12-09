<?php

namespace App\Http\Controllers\Dev;

use App\Domain\Notifications\Sms\OutboxSmsGateway;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Local/e2e only: the latest SMS sent to a number through the outbox driver. The route is not
 * registered in production, and the outbox driver itself refuses to run there.
 */
class SmsOutboxController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        abort_if(app()->isProduction() || config('notifications.sms.driver') !== 'outbox', 404);

        $message = OutboxSmsGateway::latest((string) $request->query('phone', ''));

        abort_if($message === null, 404);

        return response()->json($message)->header('Cache-Control', 'no-store');
    }
}
