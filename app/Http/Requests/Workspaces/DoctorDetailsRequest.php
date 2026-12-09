<?php

namespace App\Http\Requests\Workspaces;

use Illuminate\Foundation\Http\FormRequest;

/** Wizard step one: the doctor's name in English (required) and Bangla (optional). */
class DoctorDetailsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'name_en' => ['required', 'string', 'max:100'],
            'name_bn' => ['nullable', 'string', 'max:100'],
        ];
    }

    /** @return array{name_en: string, name_bn: ?string} */
    public function details(): array
    {
        $nameBn = $this->string('name_bn')->squish()->value();

        return [
            'name_en' => $this->string('name_en')->squish()->value(),
            'name_bn' => $nameBn === '' ? null : $nameBn,
        ];
    }

    public function attributes(): array
    {
        return [
            'name_en' => __('app.onboarding.doctor.name_en'),
            'name_bn' => __('app.onboarding.doctor.name_bn'),
        ];
    }
}
