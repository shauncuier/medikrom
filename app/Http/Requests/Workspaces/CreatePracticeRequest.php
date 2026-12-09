<?php

namespace App\Http\Requests\Workspaces;

use App\Domain\Workspaces\BmdcNumber;
use Closure;

/** Wizard step two, sent with step one's fields: BMDC number and main specialty. */
class CreatePracticeRequest extends DoctorDetailsRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'bmdc_number' => ['required', 'string', 'max:40', function (string $attribute, mixed $value, Closure $fail) {
                if (! is_string($value) || ! BmdcNumber::isValid(BmdcNumber::normalize($value))) {
                    $fail('app.onboarding.doctor.bmdc_invalid')->translate();
                }
            }],
            'specialty' => ['required', 'string', 'max:100'],
        ];
    }

    /** @return array{name_en: string, name_bn: ?string, bmdc_number: string, specialty: string} */
    public function practice(): array
    {
        return [
            ...$this->details(),
            'bmdc_number' => $this->string('bmdc_number')->value(),
            'specialty' => $this->string('specialty')->squish()->value(),
        ];
    }

    public function attributes(): array
    {
        return [
            ...parent::attributes(),
            'bmdc_number' => __('app.onboarding.doctor.bmdc_number'),
            'specialty' => __('app.onboarding.doctor.specialty'),
        ];
    }
}
