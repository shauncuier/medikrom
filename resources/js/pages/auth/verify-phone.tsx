import { Form, Head } from '@inertiajs/react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import ResendCodeButton from '@/components/resend-code-button';
import SmsCodeInput from '@/components/sms-code-input';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { useT } from '@/lib/i18n';
import { logout } from '@/routes';
import { resend, store } from '@/routes/phone/verify';

type Props = {
    phone: string;
    resendIn: number;
    codeLength: number;
    status?: string;
};

export default function VerifyPhone({
    phone,
    resendIn,
    codeLength,
    status,
}: Props) {
    const t = useT();
    const [code, setCode] = useState('');

    return (
        <>
            <Head title={t('auth.verify_phone.head')} />

            <p className="text-center text-sm font-medium" dir="ltr">
                {t('auth.verify_phone.sent_to', { phone })}
            </p>

            <Form
                {...store.form()}
                resetOnError
                onError={() => setCode('')}
                className="flex flex-col gap-6"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-2">
                            <SmsCodeInput
                                label={t('auth.verify_phone.code')}
                                length={codeLength}
                                value={code}
                                onChange={setCode}
                                disabled={processing}
                                invalid={Boolean(errors.code)}
                                describedBy="code-error"
                            />
                            <InputError
                                id="code-error"
                                role="alert"
                                className="text-center"
                                message={errors.code}
                            />
                        </div>

                        <Button
                            type="submit"
                            size="lg"
                            className="w-full"
                            disabled={processing}
                            data-test="verify-phone-button"
                        >
                            {processing && <Spinner />}
                            {t('auth.verify_phone.submit')}
                        </Button>
                    </>
                )}
            </Form>

            {status === 'code-sent' && (
                <p
                    role="status"
                    className="text-center text-sm font-medium text-success"
                >
                    {t('auth.verify_phone.code_sent')}
                </p>
            )}

            <div className="grid gap-2">
                <ResendCodeButton
                    action={resend.form()}
                    availableIn={resendIn}
                />
                <TextLink href={logout()} className="mx-auto block text-sm">
                    {t('auth.verify_phone.log_out')}
                </TextLink>
            </div>
        </>
    );
}

VerifyPhone.layout = {
    title: 'auth.verify_phone.title',
    description: 'auth.verify_phone.description',
};
