import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

export function EmptyState({
    icon: Icon,
    title,
    body,
    action,
    className,
}: {
    icon: LucideIcon;
    title: string;
    body: string;
    action?: ReactNode;
    className?: string;
}) {
    return (
        <div
            className={cn(
                'flex flex-col items-center gap-2 px-4 py-8 text-center',
                className,
            )}
        >
            <Icon className="size-8 text-muted-foreground" aria-hidden="true" />
            <p className="text-base font-semibold text-foreground">{title}</p>
            <p className="max-w-sm text-sm text-muted-foreground">{body}</p>
            {action && <div className="mt-2">{action}</div>}
        </div>
    );
}
