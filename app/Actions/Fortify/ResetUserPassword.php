<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Domain\Audit\Audit;
use App\Domain\Audit\AuditAction;
use App\Domain\Auth\Sessions\Sessions;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\ResetsUserPasswords;

class ResetUserPassword implements ResetsUserPasswords
{
    use PasswordValidationRules;

    public function __construct(private Sessions $sessions) {}

    /**
     * Validate and reset the user's forgotten password (email link).
     *
     * @param  array<string, string>  $input
     */
    public function reset(User $user, array $input): void
    {
        Validator::make($input, [
            'password' => $this->passwordRules(),
        ])->validate();

        self::apply($user, $input['password'], 'mail', $this->sessions);
    }

    /**
     * Sets the new password, clears any lockout, signs out every device and audits the reset.
     */
    public static function apply(User $user, string $password, string $channel, Sessions $sessions): void
    {
        $user->forceFill([
            'password' => $password,
            'failed_logins' => 0,
            'last_failed_at' => null,
            'locked_until' => null,
        ])->save();

        $revoked = $sessions->revokeAll($user);

        Audit::record(AuditAction::AuthPasswordReset, $user, ['channel' => $channel, 'sessions_revoked' => $revoked], $user);
    }
}
