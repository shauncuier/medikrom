import { Head, usePage } from '@inertiajs/react';
import { Building2 } from 'lucide-react';
import { PlaceholderPattern } from '@/components/ui/placeholder-pattern';
import { useT } from '@/lib/i18n';
import { dashboard } from '@/routes';

export default function Dashboard() {
    const t = useT();
    const { workspaces } = usePage().props;

    if (workspaces.length === 0) {
        return (
            <>
                <Head title={t('dashboard.title')} />
                <div className="flex flex-1 flex-col items-center justify-center gap-3 p-6 text-center">
                    <div className="flex size-12 items-center justify-center rounded-full bg-muted text-muted-foreground">
                        <Building2 className="size-6" aria-hidden="true" />
                    </div>
                    <h2 className="text-lg font-semibold">
                        {t('dashboard.noWorkspace.title')}
                    </h2>
                    <p className="max-w-md text-sm text-muted-foreground">
                        {t('dashboard.noWorkspace.body')}
                    </p>
                </div>
            </>
        );
    }

    return (
        <>
            <Head title={t('dashboard.title')} />
            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
                <div className="grid auto-rows-min gap-4 md:grid-cols-3">
                    <div className="relative aspect-video overflow-hidden rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                        <PlaceholderPattern className="absolute inset-0 size-full stroke-neutral-900/20 dark:stroke-neutral-100/20" />
                    </div>
                    <div className="relative aspect-video overflow-hidden rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                        <PlaceholderPattern className="absolute inset-0 size-full stroke-neutral-900/20 dark:stroke-neutral-100/20" />
                    </div>
                    <div className="relative aspect-video overflow-hidden rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                        <PlaceholderPattern className="absolute inset-0 size-full stroke-neutral-900/20 dark:stroke-neutral-100/20" />
                    </div>
                </div>
                <div className="relative min-h-[100vh] flex-1 overflow-hidden rounded-xl border border-sidebar-border/70 md:min-h-min dark:border-sidebar-border">
                    <PlaceholderPattern className="absolute inset-0 size-full stroke-neutral-900/20 dark:stroke-neutral-100/20" />
                </div>
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'dashboard.title',
            href: dashboard(),
        },
    ],
};
