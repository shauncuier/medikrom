import { Form, Head } from '@inertiajs/react';
import VerificationController from '@/actions/App/Http/Controllers/Doctors/VerificationController';
import { DocumentUploadSlot } from '@/components/document-upload-slot';
import type { SlotFile } from '@/components/document-upload-slot';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { VerificationStatusCard } from '@/components/verification-status-card';
import type { VerificationStatus } from '@/components/verification-status-card';
import { useT } from '@/lib/i18n';
import { show } from '@/routes/doctor-verification';

type Slot = { slot: string; required: boolean; file: SlotFile | null };

type Props = {
    status: VerificationStatus;
    bmdcNumber: string | null;
    note: string | null;
    submittedAt: string | null;
    editable: boolean;
    slots: Slot[];
    maxKilobytes: number;
};

export default function Verification({
    status,
    bmdcNumber,
    note,
    submittedAt,
    editable,
    slots,
    maxKilobytes,
}: Props) {
    const t = useT();
    const missingRequired = slots.some((slot) => slot.required && !slot.file);

    return (
        <>
            <Head title={t('verification.title')} />

            <h1 className="sr-only">{t('verification.title')}</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title={t('verification.heading')}
                    description={t('verification.description')}
                />

                <VerificationStatusCard
                    status={status}
                    bmdcNumber={bmdcNumber}
                    note={note}
                    submittedAt={submittedAt}
                    action={
                        status === 'under_review' && (
                            <Form
                                {...VerificationController.withdraw.form()}
                                options={{ preserveScroll: true }}
                                className="space-y-2"
                            >
                                {({ processing, errors }) => (
                                    <>
                                        <p className="text-sm text-muted-foreground">
                                            {t('verification.withdraw_help')}
                                        </p>
                                        <Button
                                            type="submit"
                                            variant="outline"
                                            className="min-h-11"
                                            disabled={processing}
                                        >
                                            {t('verification.withdraw')}
                                        </Button>
                                        <InputError
                                            message={errors.verification}
                                        />
                                    </>
                                )}
                            </Form>
                        )
                    }
                />

                {slots.map((slot) => (
                    <DocumentUploadSlot
                        key={slot.slot}
                        slot={slot.slot}
                        required={slot.required}
                        file={slot.file}
                        editable={editable}
                        uploadUrl={VerificationController.upload.url(slot.slot)}
                        maxMegabytes={Math.floor(maxKilobytes / 1024)}
                    />
                ))}

                {editable && (
                    <Form
                        {...VerificationController.submit.form()}
                        options={{ preserveScroll: true }}
                        className="space-y-2"
                    >
                        {({ processing, errors }) => (
                            <>
                                {missingRequired && (
                                    <p
                                        id="submit-missing"
                                        className="text-sm text-muted-foreground"
                                    >
                                        {t('verification.submit_missing')}
                                    </p>
                                )}
                                <Button
                                    type="submit"
                                    className="min-h-11 w-full sm:w-auto"
                                    disabled={processing || missingRequired}
                                    aria-describedby={
                                        missingRequired
                                            ? 'submit-missing'
                                            : undefined
                                    }
                                >
                                    {t('verification.submit')}
                                </Button>
                                <InputError message={errors.verification} />
                            </>
                        )}
                    </Form>
                )}
            </div>
        </>
    );
}

Verification.layout = {
    breadcrumbs: [
        {
            title: 'verification.title',
            href: show(),
        },
    ],
};
