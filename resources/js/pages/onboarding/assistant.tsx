import { Head, Link } from '@inertiajs/react';
import { MessageSquareText } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { useT } from '@/lib/i18n';
import { dashboard } from '@/routes';
import { assistant } from '@/routes/onboarding';

const steps = ['ask', 'open', 'join'] as const;

export default function AssistantOnboarding() {
    const t = useT();

    return (
        <>
            <Head title={t('onboarding.assistant.title')} />

            <div className="mx-auto flex w-full max-w-xl flex-col gap-6 p-4 py-8">
                <div className="flex items-start gap-4">
                    <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary">
                        <MessageSquareText
                            className="size-5"
                            aria-hidden="true"
                        />
                    </span>
                    <div className="flex flex-col gap-1">
                        <h1 className="text-xl font-semibold">
                            {t('onboarding.assistant.title')}
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {t('onboarding.assistant.body')}
                        </p>
                    </div>
                </div>

                <ol className="flex list-decimal flex-col gap-3 rounded-lg border bg-card p-4 ps-9 text-sm">
                    {steps.map((step) => (
                        <li key={step}>
                            {t(`onboarding.assistant.steps.${step}`)}
                        </li>
                    ))}
                </ol>

                <p className="text-sm text-muted-foreground">
                    {t('onboarding.assistant.number')}
                </p>

                <div>
                    <Button asChild variant="outline" className="min-h-11">
                        <Link href={dashboard()}>
                            {t('onboarding.assistant.back')}
                        </Link>
                    </Button>
                </div>
            </div>
        </>
    );
}

AssistantOnboarding.layout = {
    breadcrumbs: [
        {
            title: 'onboarding.assistant.title',
            href: assistant(),
        },
    ],
};
