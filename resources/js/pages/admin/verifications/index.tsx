import { Head, Link } from '@inertiajs/react';
import { Inbox } from 'lucide-react';
import { EmptyState } from '@/components/empty-state';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { useLocale, useT } from '@/lib/i18n';
import { index, show } from '@/routes/admin/verifications';

type PendingRequest = {
    id: string;
    doctor: string;
    doctorBn: string | null;
    bmdcNumber: string | null;
    submittedAt: string | null;
};

export default function VerificationsIndex({
    requests,
}: {
    requests: PendingRequest[];
}) {
    const t = useT();
    const locale = useLocale();
    const formatDate = (iso: string) =>
        new Date(iso).toLocaleString(locale === 'bn' ? 'bn-BD' : 'en-GB', {
            dateStyle: 'medium',
            timeStyle: 'short',
        });

    return (
        <>
            <Head title={t('admin.verifications.title')} />

            <div className="space-y-6 px-4 py-6">
                <Heading
                    title={t('admin.verifications.title')}
                    description={t('admin.verifications.description')}
                />

                {requests.length === 0 ? (
                    <EmptyState
                        icon={Inbox}
                        title={t('admin.verifications.empty_title')}
                        body={t('admin.verifications.empty_body')}
                    />
                ) : (
                    <ul className="space-y-3">
                        {requests.map((request) => (
                            <li
                                key={request.id}
                                className="flex flex-wrap items-center justify-between gap-3 rounded-lg border bg-card p-4"
                            >
                                <dl className="grid gap-1 text-sm">
                                    <div>
                                        <dt className="sr-only">
                                            {t('admin.verifications.doctor')}
                                        </dt>
                                        <dd className="text-base font-medium">
                                            {request.doctor}
                                            {request.doctorBn && (
                                                <span
                                                    lang="bn"
                                                    className="ml-2 text-muted-foreground"
                                                >
                                                    {request.doctorBn}
                                                </span>
                                            )}
                                        </dd>
                                    </div>
                                    <div className="flex gap-1">
                                        <dt className="text-muted-foreground">
                                            {t(
                                                'admin.verifications.bmdc_number',
                                            )}
                                            :
                                        </dt>
                                        <dd>{request.bmdcNumber}</dd>
                                    </div>
                                    {request.submittedAt && (
                                        <div className="flex gap-1">
                                            <dt className="text-muted-foreground">
                                                {t(
                                                    'admin.verifications.submitted_at',
                                                )}
                                                :
                                            </dt>
                                            <dd>
                                                {formatDate(
                                                    request.submittedAt,
                                                )}
                                            </dd>
                                        </div>
                                    )}
                                </dl>
                                <Button asChild className="min-h-11">
                                    <Link href={show(request.id)}>
                                        {t('admin.verifications.open')}
                                    </Link>
                                </Button>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </>
    );
}

VerificationsIndex.layout = {
    breadcrumbs: [{ title: 'admin.verifications.title', href: index() }],
};
