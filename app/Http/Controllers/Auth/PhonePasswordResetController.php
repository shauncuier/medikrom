<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Fortify\ResetUserPassword;
use App\Domain\Auth\Otp\OtpPurpose;
use App\Domain\Auth\Otp\OtpSend;
use App\Domain\Auth\Otp\OtpService;
use App\Domain\Auth\Sessions\Sessions;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\PhonePasswordResetRequest;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * F2 "Forgot password" for phone accounts: number → SMS code → new password. Every answer is the
 * same whether or not the number is registered.
 */
class PhonePasswordResetController extends Controller
{
    private const SESSION_KEY = 'password_reset.phone';

    public function __construct(private OtpService $otp) {}

    public function store(Request $request): RedirectResponse
    {
        $request->validate(['phone' => ['required', 'string', 'max:32']]);

        $phone = Phone::normalize((string) $request->input('phone'));

        if ($phone === null) {
            throw ValidationException::withMessages(['phone' => __('auth.phone_invalid')]);
        }

        $this->sendCode($phone, $request, 'phone');
        $request->session()->put(self::SESSION_KEY, $phone);

        return to_route('password.phone.edit')->with('status', __('auth.reset_phone.sent'));
    }

    public function edit(Request $request): Response|RedirectResponse
    {
        $phone = $this->pendingPhone($request);

        if ($phone === null) {
            return to_route('password.request');
        }

        return Inertia::render('auth/reset-password-phone', [
            'phone' => Phone::mask($phone),
            'resendIn' => $this->otp->resendIn($phone, OtpPurpose::Reset),
            'codeLength' => OtpService::LENGTH,
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
            'status' => $request->session()->get('status'),
        ]);
    }

    public function resend(Request $request): RedirectResponse
    {
        $phone = $this->pendingPhone($request);

        if ($phone === null) {
            return to_route('password.request');
        }

        $this->sendCode($phone, $request, 'code');

        return back()->with('status', __('auth.reset_phone.sent'));
    }

    public function update(PhonePasswordResetRequest $request, Sessions $sessions): RedirectResponse
    {
        $phone = $this->pendingPhone($request);

        if ($phone === null) {
            return to_route('password.request');
        }

        $check = $this->otp->verify($phone, OtpPurpose::Reset, $request->code(), $request->ip());
        $user = $check->passed() ? User::query()->where('phone', $phone)->first() : null;

        if ($user === null) {
            throw ValidationException::withMessages(['code' => __($check->passed() ? 'auth.otp.invalid' : $check->errorKey())]);
        }

        DB::transaction(function () use ($user, $request, $sessions) {
            // The code reached this phone, so the number is proven too.
            if ($user->phone_verified_at === null) {
                $user->forceFill(['phone_verified_at' => now()]);
            }
            ResetUserPassword::apply($user, (string) $request->validated('password'), 'sms', $sessions);
        });

        $request->session()->forget(self::SESSION_KEY);

        return to_route('login')->with('status', __('auth.reset_phone.done'));
    }

    private function sendCode(string $phone, Request $request, string $errorField): OtpSend
    {
        $user = User::query()->where('phone', $phone)->first();
        $send = $this->otp->send($phone, OtpPurpose::Reset, $user, $request->ip());

        if (! $send->sent()) {
            throw ValidationException::withMessages([$errorField => __($send->errorKey(), [
                'seconds' => $send->retryAfter,
                'minutes' => (int) ceil($send->retryAfter / 60),
            ])]);
        }

        return $send;
    }

    private function pendingPhone(Request $request): ?string
    {
        $phone = $request->session()->get(self::SESSION_KEY);

        return is_string($phone) ? $phone : null;
    }
}
