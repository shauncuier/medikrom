import { Form, Head, Link } from '@inertiajs/react';
import { ArrowLeft, FileText } from 'lucide-react';
import VerificationReviewController from '@/actions/App/Http/Controllers/Admin/VerificationReviewController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { useLocale, useT } from '@/lib/i18n';
import { index } from '@/routes/admin/verifications';

type Props = {
    request: {
        id: string;
        status: 'draft' | 'submitted' | 'approved' | 'needs_changes';
        submittedAt: string | null;
        reviewedAt: string | null;
        reviewer: string | null;
        note: string | null;
        canReview: boolean;
    };
    doctor: {
        name_en: string;
        name_bn: string | null;
        bmdc_number: string | null;
        specialty: string | null;
        specializations: string[];
        qualifications: string[];
    };
    documents: {
        slot: string;
        required: boolean;
        file: { url: string; isImage: boolean } | null;
    }[];
    noteMin: number;
    noteMax: number;
};

const statusKey = {
    draft: 'not_submitted',
    submitted: 'under_review',
    approved: 'verified',
    needs_changes: 'needs_changes',
} as const;

export default function VerificationShow({
    request,
    doctor,
    documents,
    noteMin,
    noteMax,
}: Props) {
    const t = useT();
    const locale = useLocale();
    const specialties = [...doctor.specializations, doctor.specialty]
        .filter(Boolean)
        .join(', ');

    return (
        <>
            <Head title={t('admin.verifications.title')} />

            <div className="max-w-3xl space-y-8 px-4 py-6">
                <Link
                    href={index()}
                    className="inline-flex min-h-11 items-center gap-2 text-sm underline-offset-4 hover:underline"
                >
                    <ArrowLeft className="size-4" aria-hidden="true" />
                    {t('admin.verifications.back')}
                </Link>

                <section aria-labelledby="doctor-heading" className="space-y-3">
                    <div className="flex flex-wrap items-center gap-2">
                        <h1
                            id="doctor-heading"
                            className="text-xl font-semibold"
                        >
                            {doctor.name_en}
                        </h1>
                        <Badge variant="muted">
                            {t(
                                `verification.status.${statusKey[request.status]}`,
                            )}
                        </Badge>
                    </div>
                    <dl className="grid gap-2 text-sm sm:grid-cols-[max-content_1fr] sm:gap-x-6">
                        {doctor.name_bn && (
                            <>
                                <dt className="text-muted-foreground">
                                    {t('doctor_profile.name_bn')}
                                </dt>
                                <dd lang="bn">{doctor.name_bn}</dd>
                            </>
                        )}
                        <dt className="text-muted-foreground">
                            {t('admin.verifications.bmdc_number')}
                        </dt>
                        <dd className="font-medium">{doctor.bmdc_number}</dd>
                        {specialties && (
                            <>
                                <dt className="text-muted-foreground">
                                    {t('admin.verifications.specialty')}
                                </dt>
                                <dd>{specialties}</dd>
                            </>
                        )}
                        {doctor.qualifications.length > 0 && (
                            <>
                                <dt className="text-muted-foreground">
                                    {t('admin.verifications.qualifications')}
                                </dt>
                                <dd>{doctor.qualifications.join(', ')}</dd>
                            </>
                        )}
                    </dl>
                    {request.reviewer && request.reviewedAt && (
                        <p className="text-sm text-muted-foreground">
                            {t('admin.verifications.reviewed', {
                                name: request.reviewer,
                                date: new Date(
                                    request.reviewedAt,
                                ).toLocaleDateString(
                                    locale === 'bn' ? 'bn-BD' : 'en-GB',
                                    { dateStyle: 'medium' },
                                ),
                            })}
                        </p>
                    )}
                    {request.note && (
                        <p className="text-sm whitespace-pre-line">
                            {request.note}
                        </p>
                    )}
                </section>

                <section
                    aria-labelledby="documents-heading"
                    className="space-y-3"
                >
                    <Heading
                        variant="small"
                        title={t('admin.verifications.documents')}
                    />
                    <h2 id="documents-heading" className="sr-only">
                        {t('admin.verifications.documents')}
                    </h2>
                    <ul className="grid gap-4 sm:grid-cols-2">
                        {documents.map((document) => {
                            const title = t(
                                `verification.slots.${document.slot}.title`,
                            );

                            return (
                                <li
                                    key={document.slot}
                                    className="space-y-2 rounded-lg border bg-card p-3"
                                >
                                    <p className="text-sm font-medium">
                                        {title}
                                    </p>
                                    {document.file ? (
                                        <a
                                            href={document.file.url}
                                            target="_blank"
                                            rel="noreferrer noopener"
                                            className="block space-y-2 text-sm underline underline-offset-4"
                                        >
                                            {document.file.isImage ? (
                                                <img
                                                    src={document.file.url}
                                                    alt={t(
                                                        'verification.preview_alt',
                                                        { document: title },
                                                    )}
                                                    className="max-h-64 w-full rounded-md border object-contain"
                                                />
                                            ) : (
                                                <FileText
                                                    className="size-10 text-muted-foreground"
                                                    aria-hidden="true"
                                                />
                                            )}
                                            {t(
                                                'admin.verifications.open_document',
                                                { document: title },
                                            )}
                                        </a>
                                    ) : (
                                        <p className="text-sm text-muted-foreground">
                                            {t('admin.verifications.missing')}
                                        </p>
                                    )}
                                </li>
                            );
                        })}
                    </ul>
                </section>

                {request.canReview && (
                    <section className="space-y-6">
                        <Form
                            {...VerificationReviewController.approve.form(
                                request.id,
                            )}
                        >
                            {({ processing, errors }) => (
                                <div className="space-y-2">
                                    <Button
                                        type="submit"
                                        className="min-h-11"
                                        disabled={processing}
                                    >
                                        {t('admin.verifications.approve')}
                                    </Button>
                                    <InputError message={errors.review} />
                                </div>
                            )}
                        </Form>

                        <Form
                            {...VerificationReviewController.requestChanges.form(
                                request.id,
                            )}
                            className="space-y-2"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <Label htmlFor="note">
                                        {t('admin.verifications.note')}
                                    </Label>
                                    <textarea
                                        id="note"
                                        name="note"
                                        required
                                        minLength={noteMin}
                                        maxLength={noteMax}
                                        rows={3}
                                        aria-describedby="note_help"
                                        className="flex min-h-24 w-full rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                    />
                                    <p
                                        id="note_help"
                                        className="text-sm text-muted-foreground"
                                    >
                                        {t('admin.verifications.note_help', {
                                            min: noteMin,
                                        })}
                                    </p>
                                    <InputError
                                        message={errors.note ?? errors.review}
                                    />
                                    <Button
                                        type="submit"
                                        variant="outline"
                                        className="min-h-11"
                                        disabled={processing}
                                    >
                                        {t('admin.verifications.needs_changes')}
                                    </Button>
                                </>
                            )}
                        </Form>
                    </section>
                )}
            </div>
        </>
    );
}

VerificationShow.layout = {
    breadcrumbs: [{ title: 'admin.verifications.title', href: index() }],
};
