import { ShieldCheck, UserRound } from 'lucide-react';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

/** What a practice role can see, in one card (approved staff mockup). */
export function RoleCard({
    role,
    className,
}: {
    role: string;
    className?: string;
}) {
    const t = useT();
    const Icon = role === 'PRACTICE_OWNER' ? ShieldCheck : UserRound;

    return (
        <div className={cn('flex gap-3 rounded-lg border p-3', className)}>
            <Icon
                className="mt-0.5 size-5 shrink-0 text-primary"
                aria-hidden="true"
            />
            <div className="flex min-w-0 flex-col gap-0.5">
                <span className="text-sm font-semibold">
                    {t(`staff.roles.${role}.title`)}
                </span>
                <span className="text-sm text-muted-foreground">
                    {t(`staff.roles.${role}.body`)}
                </span>
            </div>
        </div>
    );
}
