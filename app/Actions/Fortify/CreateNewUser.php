<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Domain\Auth\LoginIdentifier;
use App\Domain\Auth\Otp\OtpPurpose;
use App\Domain\Auth\Otp\OtpService;
use App\Domain\Auth\StaleUnverifiedPhones;
use App\Http\Middleware\SetLocale;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use Laravel\Fortify\Fortify;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    public function __construct(private OtpService $otp) {}

    /**
     * Sign-up with one "Mobile number or email" field. A phone account gets an SMS code and must
     * verify it before using the app; an email account gets Fortify's verification link.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        $field = Fortify::username();

        Validator::make($input, [
            'name' => $this->nameRules(),
            $field => ['required', 'string', 'max:255'],
            'password' => $this->passwordRules(),
        ])->validate();

        $identifier = LoginIdentifier::parse($input[$field]);

        if ($identifier === null) {
            throw ValidationException::withMessages([$field => __('auth.identifier_invalid')]);
        }

        if (! $identifier->isPhone()) {
            Validator::make([$field => $identifier->value], [$field => ['email', 'max:255']], [
                $field.'.email' => __('auth.identifier_invalid'),
            ])->validate();
        }

        try {
            $user = DB::transaction(function () use ($identifier, $input) {
                // A number nobody proved within a day is free again: the stale account is replaced.
                if ($identifier->isPhone()) {
                    User::query()->where('phone', $identifier->value)->staleUnverifiedPhone()->get()
                        ->each(fn (User $stale) => StaleUnverifiedPhones::delete($stale, 'signup'));
                }

                if (User::query()->where($identifier->column, $identifier->value)->exists()) {
                    throw $this->alreadyRegistered();
                }

                return User::query()->create([
                    'name' => $input['name'],
                    $identifier->column => $identifier->value,
                    'password' => $input['password'],
                    'locale' => SetLocale::fromCookie(request()),
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            throw $this->alreadyRegistered();
        }

        if ($identifier->isPhone()) {
            // A refused send (rate limit) does not undo the sign-up: the verify page offers a resend.
            $this->otp->send($identifier->value, OtpPurpose::Signup, $user, request()->ip());
        }

        return $user;
    }

    /** Same words for a taken phone and a taken email. */
    private function alreadyRegistered(): ValidationException
    {
        return ValidationException::withMessages([Fortify::username() => __('auth.already_registered')]);
    }
}
