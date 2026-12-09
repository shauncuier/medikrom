<?php

namespace App\Listeners;

use App\Domain\Audit\Audit;
use App\Domain\Audit\AuditAction;
use App\Http\Middleware\ResolveTenant;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Cookie;

/**
 * Audits sign-ins and sign-outs. Sign-out also forgets the workspace cookie, so the next person
 * on a shared front-desk computer does not start in the previous user's workspace.
 */
class AuditSignIns
{
    public function handle(Login|Logout $event): void
    {
        $user = $event->user;

        if (! $user instanceof User) {
            return;
        }

        if ($event instanceof Logout) {
            Cookie::queue(Cookie::forget(ResolveTenant::COOKIE));
            Audit::record(AuditAction::AuthLogout, $user, [], $user);

            return;
        }

        Audit::record(AuditAction::AuthLogin, $user, ['remember' => $event->remember], $user);
    }
}
