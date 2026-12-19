import {
    BadgeCheck,
    CircleDashed,
    Hourglass,
    TriangleAlert,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import { Badge } from '@/components/ui/badge';
import { useLocale, useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

export type VerificationStatus =
    | 'not_submitted'
    | 'under_review'
    | 'verified'
    | 'needs_changes';

const statuses: Record<
    VerificationStatus,
    {
        icon: LucideIcon;
        variant: 'muted' | 'info' | 'success' | 'warning';
        border: string;
    }
> = {
    not_submitted: {
        icon: CircleDashed,
        variant: 'muted',
        border: 'border-l-muted-foreground',
    },
    under_review: { icon: Hourglass, variant: 'info', border: 'border-l-info' },
    verified: {
        icon: BadgeCheck,
        variant: 'success',
        border: 'border-l-success',
    },
    needs_changes: {
        icon: TriangleAlert,
        variant: 'warning',
        border: 'border-l-warning',
    },
};

/** DESIGN-SYSTEM §7.10: the status is always named in words, never shown by colour alone. */
export function VerificationStatusCard({
    status,
    bmdcNumber,
    note,
    submittedAt,
    action,
}: {
    status: VerificationStatus;
    bmdcNumber?: string | null;
    note?: string | null;
    submittedAt?: string | null;
    action?: ReactNode;
}) {
    const t = useT();
    const locale = useLocale();
    const { icon: Icon, variant, border } = statuses[status];

    return (
        <section
            aria-labelledby="verification-status"
            className={cn(
                'space-y-3 rounded-lg border border-l-4 bg-card p-4',
                border,
            )}
        >
            <div className="flex flex-wrap items-center gap-2">
                <Badge variant={variant} id="verification-status">
                    <Icon aria-hidden="true" />
                    {t(`verification.status.${status}`)}
                </Badge>
                {status === 'under_review' && submittedAt && (
                    <span className="text-sm text-muted-foreground">
                        {t('verification.submitted_at', {
                            date: new Date(submittedAt).toLocaleDateString(
                                locale === 'bn' ? 'bn-BD' : 'en-GB',
                                { dateStyle: 'medium' },
                            ),
                        })}
                    </span>
                )}
            </div>

            <p className="text-sm">
                {t(`verification.status_body.${status}`, {
                    bmdc: bmdcNumber ?? '',
                })}
            </p>

            {status === 'needs_changes' && note && (
                <div className="rounded-md border border-warning bg-warning/10 p-3">
                    <p className="text-sm font-medium text-warning-text">
                        {t('verification.note_label')}
                    </p>
                    <p className="mt-1 text-sm whitespace-pre-line">{note}</p>
                </div>
            )}

            {action}
        </section>
    );
}
