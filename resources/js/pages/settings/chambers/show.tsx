import { Form, Head, Link } from '@inertiajs/react';
import { ArrowLeft, CalendarOff, Clock } from 'lucide-react';
import { useState } from 'react';
import ChamberController from '@/actions/App/Http/Controllers/Chambers/ChamberController';
import HolidayController from '@/actions/App/Http/Controllers/Chambers/HolidayController';
import ScheduleController from '@/actions/App/Http/Controllers/Chambers/ScheduleController';
import { ChamberFields } from '@/components/chamber-form';
import type { ChamberValues, Option } from '@/components/chamber-form';
import { EmptyState } from '@/components/empty-state';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { ScheduleForm } from '@/components/schedule-form';
import type { ScheduleValues } from '@/components/schedule-form';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useT } from '@/lib/i18n';
import { index } from '@/routes/chambers';

type Schedule = ScheduleValues & { label: string };

type Holiday = {
    id: string;
    date: string;
    label: string;
    reason: string | null;
    past: boolean;
};

type Props = {
    chamber: ChamberValues & { id: string; archived: boolean };
    schedules: Schedule[];
    holidays: Holiday[];
    today: string;
    lastHolidayDate: string;
    canManageChamber: boolean;
    canManageSchedules: boolean;
    capacityMax: number;
    types: Option[];
    districts: Option[];
    feeMax: number;
};

export default function ChamberShow({
    chamber,
    schedules,
    holidays,
    today,
    lastHolidayDate,
    canManageChamber,
    canManageSchedules,
    capacityMax,
    types,
    districts,
    feeMax,
}: Props) {
    const t = useT();
    const editableSchedules = canManageSchedules && !chamber.archived;

    return (
        <>
            <Head title={chamber.name} />

            <div className="space-y-8">
                <div className="space-y-2">
                    <Link
                        href={index()}
                        className="inline-flex min-h-11 items-center gap-2 text-sm underline-offset-4 hover:underline"
                    >
                        <ArrowLeft className="size-4" aria-hidden="true" />
                        {t('chambers.back')}
                    </Link>
                    <div className="flex flex-wrap items-center gap-2">
                        <h1 className="text-xl font-semibold break-words">
                            {chamber.name}
                        </h1>
                        {chamber.archived && (
                            <Badge variant="muted">
                                {t('chambers.archived_badge')}
                            </Badge>
                        )}
                    </div>
                </div>

                <section aria-labelledby="hours-heading" className="space-y-4">
                    <Heading
                        variant="small"
                        title={t('chambers.schedules.heading')}
                        description={t('chambers.schedules.description')}
                    />
                    <h2 id="hours-heading" className="sr-only">
                        {t('chambers.schedules.heading')}
                    </h2>

                    {schedules.length === 0 ? (
                        <EmptyState
                            icon={Clock}
                            title={t('chambers.no_hours')}
                            body={t('chambers.schedules.empty')}
                            className="rounded-lg border border-dashed"
                        />
                    ) : (
                        <ul className="divide-y rounded-lg border">
                            {schedules.map((schedule) => (
                                <ScheduleRow
                                    key={schedule.id}
                                    schedule={schedule}
                                    chamberId={chamber.id}
                                    editable={editableSchedules}
                                    capacityMax={capacityMax}
                                />
                            ))}
                        </ul>
                    )}

                    {editableSchedules && (
                        <div className="rounded-lg border p-4">
                            <ScheduleForm
                                chamberId={chamber.id}
                                capacityMax={capacityMax}
                            />
                        </div>
                    )}
                    {chamber.archived && canManageSchedules && (
                        <p className="text-sm text-muted-foreground">
                            {t('chambers.archived_locked')}
                        </p>
                    )}
                </section>

                <section
                    aria-labelledby="holidays-heading"
                    className="space-y-4 border-t pt-6"
                >
                    <Heading
                        variant="small"
                        title={t('chambers.holidays.heading')}
                        description={t('chambers.holidays.description')}
                    />
                    <h2 id="holidays-heading" className="sr-only">
                        {t('chambers.holidays.heading')}
                    </h2>

                    {holidays.length === 0 ? (
                        <EmptyState
                            icon={CalendarOff}
                            title={t('chambers.holidays.empty')}
                            body={t('chambers.holidays.description')}
                            className="rounded-lg border border-dashed"
                        />
                    ) : (
                        <ul className="divide-y rounded-lg border">
                            {holidays.map((holiday) => (
                                <li
                                    key={holiday.id}
                                    className="flex flex-wrap items-center justify-between gap-2 p-3"
                                >
                                    <div>
                                        <p className="flex items-center gap-2 font-medium">
                                            {holiday.label}
                                            {holiday.past && (
                                                <Badge variant="muted">
                                                    {t(
                                                        'chambers.holidays.past_badge',
                                                    )}
                                                </Badge>
                                            )}
                                        </p>
                                        {holiday.reason && (
                                            <p className="text-sm text-muted-foreground">
                                                {holiday.reason}
                                            </p>
                                        )}
                                    </div>
                                    {canManageChamber && !holiday.past && (
                                        <Form
                                            {...HolidayController.destroy.form(
                                                holiday.id,
                                            )}
                                            options={{ preserveScroll: true }}
                                        >
                                            {({ processing, errors }) => (
                                                <>
                                                    <Button
                                                        type="submit"
                                                        variant="outline"
                                                        size="sm"
                                                        className="min-h-11"
                                                        disabled={processing}
                                                        aria-label={t(
                                                            'chambers.holidays.remove_label',
                                                            {
                                                                date: holiday.label,
                                                            },
                                                        )}
                                                    >
                                                        {t(
                                                            'chambers.holidays.remove',
                                                        )}
                                                    </Button>
                                                    <InputError
                                                        message={errors.holiday}
                                                    />
                                                </>
                                            )}
                                        </Form>
                                    )}
                                </li>
                            ))}
                        </ul>
                    )}

                    {canManageChamber && (
                        <Form
                            {...HolidayController.store.form(chamber.id)}
                            options={{ preserveScroll: true }}
                            resetOnSuccess
                            className="grid gap-4 rounded-lg border p-4 sm:grid-cols-2"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <div className="grid gap-2">
                                        <Label htmlFor="holiday-date">
                                            {t('chambers.holidays.date')}
                                        </Label>
                                        <Input
                                            id="holiday-date"
                                            name="date"
                                            type="date"
                                            min={today}
                                            max={lastHolidayDate}
                                            required
                                            className="min-h-11"
                                        />
                                        <InputError message={errors.date} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="holiday-reason">
                                            {t('chambers.holidays.reason')}
                                        </Label>
                                        <Input
                                            id="holiday-reason"
                                            name="reason"
                                            maxLength={120}
                                            className="min-h-11"
                                        />
                                        <InputError message={errors.reason} />
                                    </div>
                                    <div>
                                        <Button
                                            type="submit"
                                            variant="outline"
                                            className="min-h-11"
                                            disabled={processing}
                                        >
                                            {t('chambers.holidays.add')}
                                        </Button>
                                    </div>
                                </>
                            )}
                        </Form>
                    )}
                </section>

                <section
                    aria-labelledby="details-heading"
                    className="space-y-4 border-t pt-6"
                >
                    <h2 id="details-heading" className="text-base font-medium">
                        {t('chambers.details')}
                    </h2>
                    {canManageChamber ? (
                        <Form
                            {...ChamberController.update.form(chamber.id)}
                            options={{ preserveScroll: true }}
                            className="space-y-4"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <ChamberFields
                                        values={chamber}
                                        errors={errors}
                                        types={types}
                                        districts={districts}
                                        feeMax={feeMax}
                                        idPrefix="chamber"
                                    />
                                    <Button
                                        type="submit"
                                        className="min-h-11"
                                        disabled={processing}
                                    >
                                        {t('chambers.save')}
                                    </Button>
                                </>
                            )}
                        </Form>
                    ) : (
                        <ReadOnlyDetails chamber={chamber} types={types} />
                    )}
                </section>

                {canManageChamber && (
                    <section className="space-y-3 border-t pt-6">
                        <p className="text-sm text-muted-foreground">
                            {t('chambers.archive_help')}
                        </p>
                        <Form
                            {...(chamber.archived
                                ? ChamberController.restore.form(chamber.id)
                                : ChamberController.archive.form(chamber.id))}
                            options={{ preserveScroll: true }}
                        >
                            {({ processing, errors }) => (
                                <>
                                    <Button
                                        type="submit"
                                        variant="outline"
                                        className="min-h-11"
                                        disabled={processing}
                                    >
                                        {t(
                                            chamber.archived
                                                ? 'chambers.restore'
                                                : 'chambers.archive',
                                        )}
                                    </Button>
                                    <InputError message={errors.chamber} />
                                </>
                            )}
                        </Form>
                    </section>
                )}
            </div>
        </>
    );
}

function ScheduleRow({
    schedule,
    chamberId,
    editable,
    capacityMax,
}: {
    schedule: Schedule;
    chamberId: string;
    editable: boolean;
    capacityMax: number;
}) {
    const t = useT();
    const [editing, setEditing] = useState(false);

    if (editing) {
        return (
            <li className="p-4">
                <ScheduleForm
                    chamberId={chamberId}
                    schedule={schedule}
                    capacityMax={capacityMax}
                    onDone={() => setEditing(false)}
                />
            </li>
        );
    }

    return (
        <li className="flex flex-wrap items-center justify-between gap-2 p-3">
            <p className="font-medium">{schedule.label}</p>
            {editable && (
                <div className="flex gap-2">
                    <Button
                        variant="outline"
                        size="sm"
                        className="min-h-11"
                        onClick={() => setEditing(true)}
                        aria-label={t('chambers.schedules.edit_label', {
                            schedule: schedule.label,
                        })}
                    >
                        {t('chambers.schedules.edit')}
                    </Button>
                    <Dialog>
                        <DialogTrigger asChild>
                            <Button
                                variant="outline"
                                size="sm"
                                className="min-h-11 text-destructive-text"
                                aria-label={t(
                                    'chambers.schedules.delete_label',
                                    { schedule: schedule.label },
                                )}
                            >
                                {t('chambers.schedules.delete')}
                            </Button>
                        </DialogTrigger>
                        <DialogContent>
                            <DialogTitle>{schedule.label}</DialogTitle>
                            <DialogDescription>
                                {t('chambers.schedules.delete_confirm')}
                            </DialogDescription>
                            <Form
                                {...ScheduleController.destroy.form(
                                    schedule.id,
                                )}
                                options={{ preserveScroll: true }}
                            >
                                {({ processing }) => (
                                    <DialogFooter className="gap-2">
                                        <DialogClose asChild>
                                            <Button
                                                variant="secondary"
                                                className="min-h-11"
                                            >
                                                {t('chambers.schedules.cancel')}
                                            </Button>
                                        </DialogClose>
                                        <Button
                                            type="submit"
                                            variant="destructive"
                                            className="min-h-11"
                                            disabled={processing}
                                        >
                                            {t('chambers.schedules.delete')}
                                        </Button>
                                    </DialogFooter>
                                )}
                            </Form>
                        </DialogContent>
                    </Dialog>
                </div>
            )}
        </li>
    );
}

function ReadOnlyDetails({
    chamber,
    types,
}: {
    chamber: ChamberValues;
    types: Option[];
}) {
    const t = useT();
    const rows: [string, string | number | null][] = [
        [
            'type',
            types.find((type) => type.value === chamber.type)?.label ?? null,
        ],
        ['address', chamber.address],
        ['area', chamber.area],
        ['serial_phone', chamber.serial_phone],
        ['fee', chamber.fee],
        ['follow_up_fee', chamber.follow_up_fee],
    ];

    return (
        <>
            <dl className="grid gap-2 text-sm sm:grid-cols-[max-content_1fr] sm:gap-x-6">
                {rows
                    .filter(([, value]) => value !== null && value !== '')
                    .map(([field, value]) => (
                        <div key={field} className="contents">
                            <dt className="text-muted-foreground">
                                {t(`chambers.fields.${field}`)}
                            </dt>
                            <dd>{value}</dd>
                        </div>
                    ))}
            </dl>
            <p className="text-sm text-muted-foreground">
                {t('chambers.read_only')}
            </p>
        </>
    );
}

ChamberShow.layout = {
    breadcrumbs: [{ title: 'chambers.title', href: index() }],
};
