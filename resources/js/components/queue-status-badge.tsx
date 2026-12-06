import {
    CalendarClock,
    Check,
    Hourglass,
    Stethoscope,
    UserX,
    X,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { useT } from '@/lib/i18n';

export type QueueStatus =
    | 'booked'
    | 'waiting'
    | 'with_doctor'
    | 'done'
    | 'no_show'
    | 'cancelled';

type BadgeVariant =
    | 'info'
    | 'warning'
    | 'default'
    | 'success'
    | 'destructive'
    | 'muted';

const statuses: Record<
    QueueStatus,
    { icon: LucideIcon; variant: BadgeVariant }
> = {
    booked: { icon: CalendarClock, variant: 'info' },
    waiting: { icon: Hourglass, variant: 'warning' },
    with_doctor: { icon: Stethoscope, variant: 'default' },
    done: { icon: Check, variant: 'success' },
    no_show: { icon: UserX, variant: 'destructive' },
    cancelled: { icon: X, variant: 'muted' },
};

export const queueStatuses = Object.keys(statuses) as QueueStatus[];

export function QueueStatusBadge({ status }: { status: QueueStatus }) {
    const t = useT();
    const { icon: Icon, variant } = statuses[status];

    return (
        <Badge variant={variant}>
            <Icon aria-hidden="true" />
            {t(`queue.status.${status}`)}
        </Badge>
    );
}
