<?php

namespace App\Http\Controllers\Auth;

use App\Domain\Audit\Audit;
use App\Domain\Audit\AuditAction;
use App\Domain\Auth\Otp\OtpPurpose;
use App\Domain\Auth\Otp\OtpService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\OtpCodeRequest;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * F1 step 3: a new phone account proves its number with the SMS code.
 */
class VerifyPhoneController extends Controller
{
    public function __construct(private OtpService $otp) {}

    public function show(Request $request): Response|RedirectResponse
    {
        $user = $this->pendingUser($request);

        if ($user === null) {
            return redirect()->intended(route('dashboard', absolute: false));
        }

        return Inertia::render('auth/verify-phone', [
            'phone' => Phone::mask((string) $user->phone),
            'resendIn' => $this->otp->resendIn((string) $user->phone, OtpPurpose::Signup),
            'codeLength' => OtpService::LENGTH,
            'status' => $request->session()->get('status'),
        ]);
    }

    public function store(OtpCodeRequest $request): RedirectResponse
    {
        $user = $this->pendingUser($request);

        if ($user === null) {
            return redirect()->intended(route('dashboard', absolute: false));
        }

        $check = $this->otp->verify((string) $user->phone, OtpPurpose::Signup, $request->code(), $request->ip());

        if (! $check->passed()) {
            throw ValidationException::withMessages(['code' => __($check->errorKey())]);
        }

        $user->forceFill(['phone_verified_at' => now()])->save();
        Audit::record(AuditAction::AuthPhoneVerified, $user, ['purpose' => OtpPurpose::Signup->value], $user);

        return redirect()->intended(route('dashboard', absolute: false));
    }

    public function resend(Request $request): RedirectResponse
    {
        $user = $this->pendingUser($request);

        if ($user === null) {
            return redirect()->intended(route('dashboard', absolute: false));
        }

        $send = $this->otp->send((string) $user->phone, OtpPurpose::Signup, $user, $request->ip());

        if (! $send->sent()) {
            throw ValidationException::withMessages(['code' => __($send->errorKey(), ['seconds' => $send->retryAfter, 'minutes' => (int) ceil($send->retryAfter / 60)])]);
        }

        return back()->with('status', 'code-sent');
    }

    /** The signed-in user if their phone still needs verifying. */
    private function pendingUser(Request $request): ?User
    {
        $user = $request->user();

        return $user instanceof User && $user->phone !== null && ! $user->isVerified() ? $user : null;
    }
}
