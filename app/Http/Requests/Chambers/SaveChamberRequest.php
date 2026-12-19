<?php

namespace App\Http\Requests\Chambers;

use App\Domain\Chambers\ChamberType;
use App\Domain\Chambers\District;
use App\Domain\Chambers\SerialPhone;
use App\Domain\Workspaces\SafeName;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Add or edit a chamber: its details and the doctor's fees there (whole taka). */
class SaveChamberRequest extends FormRequest
{
    public const FEE_MAX = 100_000;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(collect(['name', 'address', 'area', 'serial_phone'])
            ->mapWithKeys(fn (string $field) => [$field => $this->filled($field) ? $this->string($field)->squish()->value() : null])
            ->all());
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120', SafeName::rule()],
            'type' => ['required', Rule::enum(ChamberType::class)],
            'address' => ['required', 'string', 'max:255'],
            'district' => ['required', 'string', Rule::in(array_keys(District::LIST))],
            'area' => ['nullable', 'string', 'max:80'],
            'serial_phone' => ['nullable', 'string', 'max:30', function (string $attribute, mixed $value, Closure $fail) {
                if (! is_string($value) || SerialPhone::normalize($value) === null) {
                    $fail('app.chambers.phone_invalid')->translate();
                }
            }],
            'fee' => ['required', 'integer', 'min:0', 'max:'.self::FEE_MAX],
            'follow_up_fee' => ['nullable', 'integer', 'min:0', 'max:'.self::FEE_MAX],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return collect(['name', 'type', 'address', 'district', 'area', 'serial_phone', 'fee', 'follow_up_fee'])
            ->mapWithKeys(fn (string $field) => [$field => __('app.chambers.fields.'.$field)])
            ->all();
    }

    /** @return array{name: string, type: string, address: string, district: string, area: ?string, serial_phone: ?string, fee: int, follow_up_fee: ?int} */
    public function chamber(): array
    {
        $phone = $this->input('serial_phone');

        return [
            'name' => $this->string('name')->value(),
            'type' => $this->string('type')->value(),
            'address' => $this->string('address')->value(),
            'district' => $this->string('district')->value(),
            'area' => $this->filled('area') ? $this->string('area')->value() : null,
            'serial_phone' => is_string($phone) ? SerialPhone::normalize($phone) : null,
            'fee' => $this->integer('fee'),
            'follow_up_fee' => $this->filled('follow_up_fee') ? $this->integer('follow_up_fee') : null,
        ];
    }
}
