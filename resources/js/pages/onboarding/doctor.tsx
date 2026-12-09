import { Form, Head } from '@inertiajs/react';
import { useState } from 'react';
import OnboardingController from '@/actions/App/Http/Controllers/Workspaces/OnboardingController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { toBanglaDigits, useLocale, useT } from '@/lib/i18n';
import { show } from '@/routes/onboarding/doctor';

type Props = {
    step: 1 | 2;
    draft: { name_en: string; name_bn: string | null };
};

const TOTAL_STEPS = 2;

export default function DoctorOnboarding({ step: savedStep, draft }: Props) {
    const t = useT();
    const locale = useLocale();
    const [step, setStep] = useState<1 | 2>(savedStep);
    const stepLabel = t('onboarding.doctor.step', {
        current: locale === 'bn' ? toBanglaDigits(step) : step,
        total: locale === 'bn' ? toBanglaDigits(TOTAL_STEPS) : TOTAL_STEPS,
    });

    return (
        <>
            <Head title={t('onboarding.doctor.title')} />

            <div className="mx-auto flex w-full max-w-xl flex-col gap-6 p-4 py-8">
                <div className="flex flex-col gap-1">
                    <p className="text-sm font-medium text-primary">
                        {stepLabel}
                    </p>
                    <h1 className="text-xl font-semibold">
                        {t('onboarding.doctor.title')}
                    </h1>
                </div>

                {step === 1 ? (
                    <Form
                        {...OnboardingController.storeDetails.form()}
                        onSuccess={() => setStep(2)}
                        className="flex flex-col gap-6"
                    >
                        {({ processing, errors }) => (
                            <>
                                <Heading
                                    variant="small"
                                    title={t(
                                        'onboarding.doctor.details_heading',
                                    )}
                                    description={t(
                                        'onboarding.doctor.details_description',
                                    )}
                                />
                                <div className="grid gap-2">
                                    <Label htmlFor="name_en">
                                        {t('onboarding.doctor.name_en')}
                                    </Label>
                                    <Input
                                        id="name_en"
                                        name="name_en"
                                        defaultValue={draft.name_en}
                                        required
                                        maxLength={100}
                                        autoComplete="name"
                                        lang="en"
                                        className="min-h-11"
                                    />
                                    <InputError message={errors.name_en} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="name_bn">
                                        {t('onboarding.doctor.name_bn')}
                                    </Label>
                                    <Input
                                        id="name_bn"
                                        name="name_bn"
                                        defaultValue={draft.name_bn ?? ''}
                                        maxLength={100}
                                        lang="bn"
                                        className="min-h-11"
                                    />
                                    <InputError message={errors.name_bn} />
                                </div>
                                <Button
                                    type="submit"
                                    className="min-h-11 w-full sm:w-auto"
                                    disabled={processing}
                                >
                                    {processing && <Spinner />}
                                    {t('onboarding.doctor.continue')}
                                </Button>
                            </>
                        )}
                    </Form>
                ) : (
                    <Form
                        {...OnboardingController.storeDoctor.form()}
                        className="flex flex-col gap-6"
                    >
                        {({ processing, errors }) => (
                            <>
                                <input
                                    type="hidden"
                                    name="name_en"
                                    value={draft.name_en}
                                />
                                <input
                                    type="hidden"
                                    name="name_bn"
                                    value={draft.name_bn ?? ''}
                                />
                                <Heading
                                    variant="small"
                                    title={t(
                                        'onboarding.doctor.professional_heading',
                                    )}
                                    description={t(
                                        'onboarding.doctor.professional_description',
                                    )}
                                />
                                <InputError
                                    message={errors.name_en ?? errors.name_bn}
                                />
                                <div className="grid gap-2">
                                    <Label htmlFor="bmdc_number">
                                        {t('onboarding.doctor.bmdc_number')}
                                    </Label>
                                    <Input
                                        id="bmdc_number"
                                        name="bmdc_number"
                                        required
                                        maxLength={40}
                                        autoCapitalize="characters"
                                        autoComplete="off"
                                        spellCheck={false}
                                        dir="ltr"
                                        aria-describedby="bmdc-help"
                                        aria-invalid={
                                            errors.bmdc_number
                                                ? true
                                                : undefined
                                        }
                                        className="min-h-11"
                                    />
                                    <p
                                        id="bmdc-help"
                                        className="text-sm text-muted-foreground"
                                    >
                                        {t('onboarding.doctor.bmdc_help')}
                                    </p>
                                    <InputError message={errors.bmdc_number} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="specialty">
                                        {t('onboarding.doctor.specialty')}
                                    </Label>
                                    <Input
                                        id="specialty"
                                        name="specialty"
                                        required
                                        maxLength={100}
                                        placeholder={t(
                                            'onboarding.doctor.specialty_placeholder',
                                        )}
                                        className="min-h-11"
                                    />
                                    <InputError message={errors.specialty} />
                                </div>
                                <div className="flex flex-col-reverse gap-3 sm:flex-row">
                                    <Button
                                        type="button"
                                        variant="outline"
                                        className="min-h-11"
                                        onClick={() => setStep(1)}
                                    >
                                        {t('onboarding.doctor.back')}
                                    </Button>
                                    <Button
                                        type="submit"
                                        className="min-h-11"
                                        disabled={processing}
                                    >
                                        {processing && <Spinner />}
                                        {processing
                                            ? t('onboarding.doctor.submitting')
                                            : t('onboarding.doctor.submit')}
                                    </Button>
                                </div>
                            </>
                        )}
                    </Form>
                )}
            </div>
        </>
    );
}

DoctorOnboarding.layout = {
    breadcrumbs: [
        {
            title: 'onboarding.doctor.title',
            href: show(),
        },
    ],
};
