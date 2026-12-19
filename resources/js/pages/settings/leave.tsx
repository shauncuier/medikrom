import { Form, Head } from '@inertiajs/react';
import { CalendarOff } from 'lucide-react';
import LeaveController from '@/actions/App/Http/Controllers/Chambers/LeaveController';
import { EmptyState } from '@/components/empty-state';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useT } from '@/lib/i18n';
import { index } from '@/routes/leave';

type Leave = {
    id: string;
    from: string;
    to: string;
    reason: string | null;
    notifyPatients: boolean;
    state: 'upcoming' | 'current' | 'past';
};

type Props = {
    leaves: Leave[];
    today: string;
    maxDays: number;
    canManage: boolean;
};

export default function LeavePage({ leaves, today, canManage }: Props) {
    const t = useT();

    return (
        <>
            <Head title={t('leave.title')} />

            <h1 className="sr-only">{t('leave.title')}</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title={t('leave.title')}
                    description={t('leave.description')}
                />

                {leaves.length === 0 ? (
                    <EmptyState
                        icon={CalendarOff}
                        title={t('leave.empty')}
                        body={t('leave.description')}
                        className="rounded-lg border border-dashed"
                    />
                ) : (
                    <ul className="divide-y rounded-lg border">
                        {leaves.map((leave) => {
                            const range = t('leave.range', {
                                from: leave.from,
                                to: leave.to,
                            });

                            return (
                                <li
                                    key={leave.id}
                                    className="flex flex-wrap items-center justify-between gap-2 p-3"
                                >
                                    <div className="space-y-1">
                                        <p className="font-medium">{range}</p>
                                        <Badge
                                            variant={
                                                leave.state === 'current'
                                                    ? 'warning'
                                                    : 'muted'
                                            }
                                        >
                                            {t(`leave.states.${leave.state}`)}
                                        </Badge>
                                        {leave.reason && (
                                            <p className="text-sm text-muted-foreground">
                                                {leave.reason}
                                            </p>
                                        )}
                                    </div>
                                    {canManage && leave.state !== 'past' && (
                                        <Form
                                            {...LeaveController.destroy.form(
                                                leave.id,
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
                                                            'leave.remove_label',
                                                            {
                                                                from: leave.from,
                                                                to: leave.to,
                                                            },
                                                        )}
                                                    >
                                                        {t(
                                                            leave.state ===
                                                                'current'
                                                                ? 'leave.end_now'
                                                                : 'leave.remove',
                                                        )}
                                                    </Button>
                                                    <InputError
                                                        message={errors.leave}
                                                    />
                                                </>
                                            )}
                                        </Form>
                                    )}
                                </li>
                            );
                        })}
                    </ul>
                )}

                {canManage ? (
                    <Form
                        {...LeaveController.store.form()}
                        options={{ preserveScroll: true }}
                        resetOnSuccess
                        className="space-y-4 rounded-lg border p-4"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid grid-cols-2 gap-4">
                                    <div className="grid gap-2">
                                        <Label htmlFor="leave-from">
                                            {t('leave.from')}
                                        </Label>
                                        <Input
                                            id="leave-from"
                                            name="starts_on"
                                            type="date"
                                            min={today}
                                            required
                                            className="min-h-11"
                                        />
                                        <InputError
                                            message={errors.starts_on}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="leave-to">
                                            {t('leave.to')}
                                        </Label>
                                        <Input
                                            id="leave-to"
                                            name="ends_on"
                                            type="date"
                                            min={today}
                                            required
                                            className="min-h-11"
                                        />
                                        <InputError message={errors.ends_on} />
                                    </div>
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="leave-reason">
                                        {t('leave.reason')}
                                    </Label>
                                    <Input
                                        id="leave-reason"
                                        name="reason"
                                        maxLength={120}
                                        className="min-h-11"
                                    />
                                    <InputError message={errors.reason} />
                                </div>
                                <div className="flex items-start gap-3">
                                    <input
                                        type="hidden"
                                        name="notify_patients"
                                        value="0"
                                    />
                                    <Checkbox
                                        id="leave-notify"
                                        name="notify_patients"
                                        value="1"
                                        defaultChecked
                                        className="mt-1 size-5"
                                        aria-describedby="leave-notify-help"
                                    />
                                    <div className="grid gap-1">
                                        <Label htmlFor="leave-notify">
                                            {t('leave.notify')}
                                        </Label>
                                        <p
                                            id="leave-notify-help"
                                            className="text-sm text-muted-foreground"
                                        >
                                            {t('leave.notify_help')}
                                        </p>
                                    </div>
                                </div>
                                <Button
                                    type="submit"
                                    className="min-h-11"
                                    disabled={processing}
                                >
                                    {t('leave.add')}
                                </Button>
                            </>
                        )}
                    </Form>
                ) : (
                    <p className="text-sm text-muted-foreground">
                        {t('leave.read_only')}
                    </p>
                )}
            </div>
        </>
    );
}

LeavePage.layout = {
    breadcrumbs: [{ title: 'leave.title', href: index() }],
};
