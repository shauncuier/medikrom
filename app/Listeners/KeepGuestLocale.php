<?php

namespace App\Listeners;

use App\Http\Middleware\SetLocale;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;

/**
 * A user who never picked a language keeps the one they chose as a guest.
 */
class KeepGuestLocale
{
    public function __construct(private Request $request) {}

    public function handle(Login|Registered $event): void
    {
        $user = $event->user;

        if (! $user instanceof User || $user->locale !== null) {
            return;
        }

        $locale = SetLocale::fromCookie($this->request);

        if ($locale !== null) {
            $user->forceFill(['locale' => $locale])->save();
        }
    }
}
