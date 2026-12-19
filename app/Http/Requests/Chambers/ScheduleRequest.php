<?php

namespace App\Http\Requests\Chambers;

use App\Domain\Chambers\ScheduleMode;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * One sitting time for one or more weekdays (add) or one weekday (edit). Local Asia/Dhaka times in
 * 15-minute steps, ending later the same day and lasting at least 30 minutes. Serial mode only.
 */
class ScheduleRequest extends FormRequest
{
    public const CAPACITY_MAX = 300;

    public const MIN_MINUTES = 30;

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $time = ['required', 'string', 'regex:/^([01]\d|2[0-3]):(00|15|30|45)$/D'];
        $editing = $this->isMethod('PATCH');

        return [
            ...($editing
                ? ['weekday' => ['required', 'integer', 'between:0,6']]
                : ['weekdays' => ['required', 'array', 'min:1', 'max:7'], 'weekdays.*' => ['integer', 'between:0,6', 'distinct']]),
            'start_time' => $time,
            'end_time' => [...$time, function (string $attribute, mixed $value, Closure $fail) {
                $start = self::minutes($this->input('start_time'));
                $end = self::minutes($value);

                if ($start !== null && $end !== null && $end - $start < self::MIN_MINUTES) {
                    $fail('app.chambers.schedules.too_short')->translate(['minutes' => self::MIN_MINUTES]);
                }
            }],
            'mode' => ['sometimes', Rule::in([ScheduleMode::Serial->value])],
            'capacity' => ['required', 'integer', 'min:1', 'max:'.self::CAPACITY_MAX],
            'online_serials' => ['nullable', 'integer', 'min:0', 'lte:capacity'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return collect(['weekdays', 'weekday', 'start_time', 'end_time', 'capacity', 'online_serials'])
            ->mapWithKeys(fn (string $field) => [$field => __('app.chambers.schedules.fields.'.$field)])
            ->all();
    }

    /** @return array{weekdays: list<int>, start_time: string, end_time: string, capacity: int, online_serials: ?int} */
    public function sittings(): array
    {
        $weekdays = array_values(array_unique(array_map('intval', (array) $this->input('weekdays', []))));
        sort($weekdays);

        return ['weekdays' => $weekdays, ...$this->times()];
    }

    /** @return array{weekday: int, start_time: string, end_time: string, capacity: int, online_serials: ?int} */
    public function sitting(): array
    {
        return ['weekday' => $this->integer('weekday'), ...$this->times()];
    }

    /** @return array{start_time: string, end_time: string, capacity: int, online_serials: ?int} */
    private function times(): array
    {
        return [
            'start_time' => $this->string('start_time')->value(),
            'end_time' => $this->string('end_time')->value(),
            'capacity' => $this->integer('capacity'),
            'online_serials' => $this->filled('online_serials') ? $this->integer('online_serials') : null,
        ];
    }

    private static function minutes(mixed $time): ?int
    {
        if (! is_string($time) || preg_match('/^(\d{2}):(\d{2})$/D', $time, $parts) !== 1) {
            return null;
        }

        return (int) $parts[1] * 60 + (int) $parts[2];
    }
}
