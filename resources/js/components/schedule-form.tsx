import { Form } from '@inertiajs/react';
import { useState } from 'react';
import ScheduleController from '@/actions/App/Http/Controllers/Chambers/ScheduleController';
import InputError from '@/components/input-error';
import { NativeSelect } from '@/components/native-select';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { WeekdayChips } from '@/components/weekday-chips';
import { useLocale, useT } from '@/lib/i18n';
import {
    QUARTER_HOURS,
    WEEKDAY_ORDER,
    formatNumber,
    formatTime,
} from '@/lib/schedule';

export type ScheduleValues = {
    id: string;
    weekday: number;
    start_time: string;
    end_time: string;
    capacity: number;
    online_serials: number | null;
};

/**
 * Add weekly hours (several days at once) or edit one sitting. Shows the preview line
 * ("Saturday 5:00 PM – 9:00 PM, up to 40 serials") before saving.
 */
export function ScheduleForm({
    chamberId,
    schedule,
    capacityMax,
    onDone,
}: {
    chamberId: string;
    schedule?: ScheduleValues;
    capacityMax: number;
    onDone?: () => void;
}) {
    const t = useT();
    const locale = useLocale();
    const editing = schedule !== undefined;
    const prefix = editing ? `schedule-${schedule.id}` : 'schedule-new';

    const [days, setDays] = useState<number[]>(
        editing ? [schedule.weekday] : [],
    );
    const [start, setStart] = useState(schedule?.start_time ?? '17:00');
    const [end, setEnd] = useState(schedule?.end_time ?? '21:00');
    const [capacity, setCapacity] = useState(String(schedule?.capacity ?? 40));

    const action = editing
        ? ScheduleController.update.form(schedule.id)
        : ScheduleController.store.form(chamberId);
    const orderedDays = WEEKDAY_ORDER.filter((day) => days.includes(day));
    const capacityNumber = Number(capacity);
    const preview =
        orderedDays.length > 0 && end > start && capacityNumber > 0
            ? t('chambers.schedules.preview', {
                  day: orderedDays
                      .map((day) => t(`weekdays.long.${day}`))
                      .join(', '),
                  start: formatTime(start, locale),
                  end: formatTime(end, locale),
                  capacity: formatNumber(capacityNumber, locale),
              })
            : null;

    return (
        <Form
            {...action}
            options={{ preserveScroll: true }}
            onSuccess={() => {
                if (!editing) {
                    setDays([]);
                }

                onDone?.();
            }}
            className="space-y-4"
        >
            {({ processing, errors }) => (
                <>
                    {editing ? (
                        <div className="grid gap-2">
                            <Label htmlFor={`${prefix}-weekday`}>
                                {t('chambers.schedules.fields.weekday')}
                            </Label>
                            <NativeSelect
                                id={`${prefix}-weekday`}
                                name="weekday"
                                value={String(days[0])}
                                onChange={(event) =>
                                    setDays([Number(event.target.value)])
                                }
                            >
                                {WEEKDAY_ORDER.map((day) => (
                                    <option key={day} value={day}>
                                        {t(`weekdays.long.${day}`)}
                                    </option>
                                ))}
                            </NativeSelect>
                            <InputError message={errors.weekday} />
                        </div>
                    ) : (
                        <fieldset className="grid gap-2">
                            <legend className="mb-2 text-sm font-medium">
                                {t('chambers.schedules.fields.weekdays')}
                            </legend>
                            <WeekdayChips
                                selected={days}
                                onChange={setDays}
                                describedBy={`${prefix}-days-help`}
                            />
                            <p
                                id={`${prefix}-days-help`}
                                className="text-sm text-muted-foreground"
                            >
                                {t('chambers.schedules.days_help')}
                            </p>
                            <InputError
                                message={
                                    errors.weekdays ?? errors['weekdays.0']
                                }
                            />
                        </fieldset>
                    )}

                    <div className="grid grid-cols-2 gap-4">
                        <div className="grid gap-2">
                            <Label htmlFor={`${prefix}-start`}>
                                {t('chambers.schedules.fields.start_time')}
                            </Label>
                            <NativeSelect
                                id={`${prefix}-start`}
                                name="start_time"
                                value={start}
                                onChange={(event) =>
                                    setStart(event.target.value)
                                }
                            >
                                {QUARTER_HOURS.map((time) => (
                                    <option key={time} value={time}>
                                        {formatTime(time, locale)}
                                    </option>
                                ))}
                            </NativeSelect>
                            <InputError message={errors.start_time} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor={`${prefix}-end`}>
                                {t('chambers.schedules.fields.end_time')}
                            </Label>
                            <NativeSelect
                                id={`${prefix}-end`}
                                name="end_time"
                                value={end}
                                onChange={(event) => setEnd(event.target.value)}
                            >
                                {QUARTER_HOURS.map((time) => (
                                    <option key={time} value={time}>
                                        {formatTime(time, locale)}
                                    </option>
                                ))}
                            </NativeSelect>
                            <InputError message={errors.end_time} />
                        </div>
                    </div>

                    <div className="grid grid-cols-2 gap-4">
                        <div className="grid gap-2">
                            <Label htmlFor={`${prefix}-capacity`}>
                                {t('chambers.schedules.fields.capacity')}
                            </Label>
                            <Input
                                id={`${prefix}-capacity`}
                                name="capacity"
                                type="number"
                                inputMode="numeric"
                                min={1}
                                max={capacityMax}
                                value={capacity}
                                onChange={(event) =>
                                    setCapacity(event.target.value)
                                }
                                required
                                className="min-h-11"
                            />
                            <InputError message={errors.capacity} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor={`${prefix}-online`}>
                                {t('chambers.schedules.fields.online_serials')}
                            </Label>
                            <Input
                                id={`${prefix}-online`}
                                name="online_serials"
                                type="number"
                                inputMode="numeric"
                                min={0}
                                max={capacityNumber || capacityMax}
                                defaultValue={schedule?.online_serials ?? ''}
                                aria-describedby={`${prefix}-online-help`}
                                className="min-h-11"
                            />
                            <InputError message={errors.online_serials} />
                        </div>
                    </div>
                    <p
                        id={`${prefix}-online-help`}
                        className="text-sm text-muted-foreground"
                    >
                        {t('chambers.schedules.online_help')}
                    </p>

                    {preview && (
                        <p
                            className="rounded-md bg-muted px-3 py-2 text-sm font-medium"
                            aria-live="polite"
                        >
                            {preview}
                        </p>
                    )}

                    <InputError message={errors.schedule} />

                    <div className="flex flex-wrap gap-2">
                        <Button
                            type="submit"
                            className="min-h-11"
                            disabled={processing}
                        >
                            {t(
                                editing
                                    ? 'chambers.schedules.save'
                                    : 'chambers.schedules.add',
                            )}
                        </Button>
                        {onDone && (
                            <Button
                                type="button"
                                variant="secondary"
                                className="min-h-11"
                                onClick={onDone}
                            >
                                {t('chambers.schedules.cancel')}
                            </Button>
                        )}
                    </div>
                </>
            )}
        </Form>
    );
}
