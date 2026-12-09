import { Head, Link, usePage } from '@inertiajs/react';
import { ChevronRight, Stethoscope, UserRound } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { PlaceholderPattern } from '@/components/ui/placeholder-pattern';
import { useT } from '@/lib/i18n';
import { dashboard } from '@/routes';
import { assistant as onboardingAssistant } from '@/routes/onboarding';
import { show as onboardingDoctor } from '@/routes/onboarding/doctor';

function ChoiceCard({
    href,
    icon: Icon,
    title,
    body,
}: {
    href: string;
    icon: LucideIcon;
    title: string;
    body: string;
}) {
    return (
        <li>
            <Link
                href={href}
                className="flex min-h-16 items-center gap-4 rounded-lg border bg-card p-4 text-left transition-colors hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            >
                <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary">
                    <Icon className="size-5" aria-hidden="true" />
                </span>
                <span className="flex min-w-0 flex-1 flex-col gap-0.5">
                    <span className="font-semibold text-foreground">
                        {title}
                    </span>
                    <span className="text-sm text-muted-foreground">
                        {body}
                    </span>
                </span>
                <ChevronRight
                    className="size-5 shrink-0 text-muted-foreground"
                    aria-hidden="true"
                />
            </Link>
        </li>
    );
}

export default function Dashboard() {
    const t = useT();
    const { workspaces } = usePage().props;

    if (workspaces.length === 0) {
        return (
            <>
                <Head title={t('dashboard.title')} />
                <div className="mx-auto flex w-full max-w-xl flex-1 flex-col gap-6 p-4 py-8">
                    <div className="flex flex-col gap-1">
                        <h1 className="text-xl font-semibold">
                            {t('dashboard.choose.title')}
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {t('dashboard.choose.body')}
                        </p>
                    </div>
                    <ul className="flex flex-col gap-3">
                        <ChoiceCard
                            href={onboardingDoctor.url()}
                            icon={Stethoscope}
                            title={t('dashboard.choose.doctor_title')}
                            body={t('dashboard.choose.doctor_body')}
                        />
                        <ChoiceCard
                            href={onboardingAssistant.url()}
                            icon={UserRound}
                            title={t('dashboard.choose.assistant_title')}
                            body={t('dashboard.choose.assistant_body')}
                        />
                    </ul>
                    <p className="text-sm text-muted-foreground">
                        <span className="font-medium text-foreground">
                            {t('dashboard.noWorkspace.title')}
                        </span>{' '}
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
                        <PlaceholderPattern className="absolute inset-0 size-full stroke-foreground/20" />
                    </div>
                    <div className="relative aspect-video overflow-hidden rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                        <PlaceholderPattern className="absolute inset-0 size-full stroke-foreground/20" />
                    </div>
                    <div className="relative aspect-video overflow-hidden rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                        <PlaceholderPattern className="absolute inset-0 size-full stroke-foreground/20" />
                    </div>
                </div>
                <div className="relative min-h-[100vh] flex-1 overflow-hidden rounded-xl border border-sidebar-border/70 md:min-h-min dark:border-sidebar-border">
                    <PlaceholderPattern className="absolute inset-0 size-full stroke-foreground/20" />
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
