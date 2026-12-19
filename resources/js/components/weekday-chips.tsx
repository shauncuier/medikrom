import { useT } from '@/lib/i18n';
import { WEEKDAY_ORDER } from '@/lib/schedule';

/**
 * Days as toggle chips, Saturday first. Each chip is a real checkbox (name="weekdays[]"), so it
 * submits with the form and screen readers announce it as checked or not.
 */
export function WeekdayChips({
    selected,
    onChange,
    describedBy,
}: {
    selected: number[];
    onChange: (days: number[]) => void;
    describedBy?: string;
}) {
    const t = useT();

    return (
        <div className="flex flex-wrap gap-2" aria-describedby={describedBy}>
            {WEEKDAY_ORDER.map((day) => {
                const checked = selected.includes(day);

                return (
                    <label
                        key={day}
                        className="relative flex min-h-11 min-w-14 cursor-pointer items-center justify-center rounded-full border px-3 text-sm font-medium has-[:checked]:border-primary has-[:checked]:bg-primary has-[:checked]:text-primary-foreground has-[:focus-visible]:ring-[3px] has-[:focus-visible]:ring-ring/50"
                    >
                        <input
                            type="checkbox"
                            name="weekdays[]"
                            value={day}
                            checked={checked}
                            onChange={() =>
                                onChange(
                                    checked
                                        ? selected.filter((d) => d !== day)
                                        : [...selected, day],
                                )
                            }
                            className="sr-only"
                        />
                        <span aria-hidden="true">
                            {t(`weekdays.short.${day}`)}
                        </span>
                        <span className="sr-only">
                            {t(`weekdays.long.${day}`)}
                        </span>
                    </label>
                );
            })}
        </div>
    );
}
