<?php

namespace App\Http\Requests\Auth;

use App\Domain\Auth\Otp\OtpService;
use App\Support\BanglaDigits;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A 6-digit SMS code, typed in Latin or Bangla digits.
 */
class OtpCodeRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $this->merge(['code' => preg_replace('/\s+/u', '', BanglaDigits::toLatin($this->input('code')))]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'regex:/^\d{'.OtpService::LENGTH.'}$/D'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => __('auth.otp.format', ['length' => OtpService::LENGTH]),
            'code.regex' => __('auth.otp.format', ['length' => OtpService::LENGTH]),
        ];
    }

    public function code(): string
    {
        return (string) $this->validated('code');
    }
}
