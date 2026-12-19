<?php

namespace App\Http\Requests\Doctors;

use App\Domain\Workspaces\BmdcNumber;
use App\Domain\Workspaces\SafeName;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Settings → Doctor profile. Qualifications arrive as one line each in a textarea. */
class UpdateDoctorProfileRequest extends FormRequest
{
    /** Languages a doctor may say they speak; labels live under app.doctor_profile.language_names. */
    public const LANGUAGES = ['bn', 'en', 'hi', 'ur', 'ar'];

    public const QUALIFICATIONS_MAX = 10;

    public const QUALIFICATION_MAX_LENGTH = 150;

    public const BIO_MAX_LENGTH = 500;

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'name_en' => ['required', 'string', 'max:100', SafeName::rule()],
            'name_bn' => ['nullable', 'string', 'max:100', SafeName::rule()],
            'bmdc_number' => ['required', 'string', 'max:40', function (string $attribute, mixed $value, Closure $fail) {
                if (! is_string($value) || ! BmdcNumber::isValid(BmdcNumber::normalize($value))) {
                    $fail('app.onboarding.doctor.bmdc_invalid')->translate();
                }
            }],
            'specialty' => ['nullable', 'string', 'max:100'],
            'specializations' => ['array', 'max:5'],
            'specializations.*' => ['string', 'distinct', Rule::exists('specializations', 'id')],
            'qualifications' => ['nullable', 'string', 'max:2000', function (string $attribute, mixed $value, Closure $fail) {
                $lines = self::lines(is_string($value) ? $value : '');

                if (count($lines) > self::QUALIFICATIONS_MAX) {
                    $fail('app.doctor_profile.qualifications_too_many')->translate(['max' => self::QUALIFICATIONS_MAX]);
                } elseif (array_filter($lines, fn (string $line) => mb_strlen($line) > self::QUALIFICATION_MAX_LENGTH) !== []) {
                    $fail('app.doctor_profile.qualification_too_long')->translate(['max' => self::QUALIFICATION_MAX_LENGTH]);
                }
            }],
            'bio_en' => ['nullable', 'string', 'max:'.self::BIO_MAX_LENGTH],
            'bio_bn' => ['nullable', 'string', 'max:'.self::BIO_MAX_LENGTH],
            'languages' => ['array'],
            'languages.*' => ['string', 'distinct', Rule::in(self::LANGUAGES)],
        ];
    }

    /** @return array{name_en: string, name_bn: ?string, bmdc_number: string, specialty: ?string, specializations: list<string>, qualifications: list<string>, bio_en: ?string, bio_bn: ?string, languages: list<string>} */
    public function profile(): array
    {
        return [
            'name_en' => $this->string('name_en')->squish()->value(),
            'name_bn' => $this->optional('name_bn'),
            'bmdc_number' => $this->string('bmdc_number')->value(),
            'specialty' => $this->optional('specialty'),
            'specializations' => array_values(array_map('strval', $this->array('specializations'))),
            'qualifications' => self::lines($this->string('qualifications')->value()),
            'bio_en' => $this->optional('bio_en', squish: false),
            'bio_bn' => $this->optional('bio_bn', squish: false),
            // Keep the offered order, whatever order the boxes were ticked in.
            'languages' => array_values(array_intersect(self::LANGUAGES, $this->array('languages'))),
        ];
    }

    public function attributes(): array
    {
        return [
            'name_en' => __('app.onboarding.doctor.name_en'),
            'name_bn' => __('app.onboarding.doctor.name_bn'),
            'bmdc_number' => __('app.onboarding.doctor.bmdc_number'),
            'specialty' => __('app.doctor_profile.other_specialty'),
            'specializations' => __('app.doctor_profile.specializations'),
            'qualifications' => __('app.doctor_profile.qualifications'),
            'bio_en' => __('app.doctor_profile.bio_en'),
            'bio_bn' => __('app.doctor_profile.bio_bn'),
            'languages' => __('app.doctor_profile.languages'),
        ];
    }

    /** @return list<string> non-empty, squished lines */
    private static function lines(string $value): array
    {
        $lines = array_map(fn (string $line) => (string) preg_replace('/\s+/u', ' ', trim($line)), preg_split('/\R/u', $value) ?: []);

        return array_values(array_filter($lines, fn (string $line) => $line !== ''));
    }

    private function optional(string $key, bool $squish = true): ?string
    {
        $value = $squish ? $this->string($key)->squish()->value() : trim($this->string($key)->value());

        return $value === '' ? null : $value;
    }
}
