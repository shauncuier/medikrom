<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController extends Controller
{
    private const READ_SHOWN = 50;

    public function index(Request $request): Response
    {
        $user = self::user($request);

        $unread = $user->unreadNotifications()->latest()->get();
        $read = $user->readNotifications()->latest()->limit(self::READ_SHOWN)->get();

        return Inertia::render('notifications/index', [
            'notifications' => $unread->concat($read)->map(self::present(...))->values()->all(),
        ]);
    }

    public function update(Request $request, string $notification): RedirectResponse
    {
        self::user($request)->notifications()->findOrFail($notification)->markAsRead();

        return back();
    }

    /**
     * Rendered now, in the viewer's current language: the row stores only the event and its variables.
     *
     * @return array{id: string, event: string, title: string, body: string, read: bool, created_at: string|null, created_ago: string|null}
     */
    private static function present(DatabaseNotification $notification): array
    {
        /** @var array{event?: string, variables?: array<string, string|int>} $data */
        $data = $notification->data;
        $event = $data['event'] ?? $notification->type;
        $key = "notifications.events.{$event}.inbox";
        $known = trans()->has($key.'.title');
        $variables = $data['variables'] ?? [];

        return [
            'id' => $notification->id,
            'event' => $event,
            'title' => $known ? __($key.'.title', $variables) : __('notifications.fallback.title'),
            'body' => $known ? __($key.'.body', $variables) : __('notifications.fallback.body'),
            'read' => $notification->read_at !== null,
            'created_at' => $notification->created_at?->toIso8601String(),
            'created_ago' => $notification->created_at?->settings(['locale' => app()->getLocale()])->diffForHumans(),
        ];
    }

    private static function user(Request $request): User
    {
        $user = $request->user();

        return $user instanceof User ? $user : abort(401);
    }
}
