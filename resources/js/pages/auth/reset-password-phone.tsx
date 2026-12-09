import { Form, Head } from '@inertiajs/react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import ResendCodeButton from '@/components/resend-code-button';
import SmsCodeInput from '@/components/sms-code-input';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { useT } from '@/lib/i18n';
import { request } from '@/routes/password';
import { resend, update } from '@/routes/password/phone';

type Props = {
    phone: string;
    resendIn: number;
    codeLength: number;
    passwordRules: string;
    status?: string;
};

export default function ResetPasswordPhone({
    phone,
    resendIn,
    codeLength,
    passwordRules,
    status,
}: Props) {
    const t = useT();
    const [code, setCode] = useState('');

    return (
        <>
            <Head title={t('auth.reset_password_phone.head')} />

            {status && (
                <p
                    role="status"
                    className="text-center text-sm font-medium text-success"
                >
                    {status}
                </p>
            )}

            <p className="text-center text-sm font-medium" dir="ltr">
                {t('auth.reset_password_phone.sent_to', { phone })}
            </p>

            <Form
                {...update.form()}
                resetOnError={['password', 'password_confirmation']}
                onError={(errors) => errors.code && setCode('')}
                className="flex flex-col gap-6"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-2">
                            <SmsCodeInput
                                label={t('auth.reset_password_phone.code')}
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

                        <div className="grid gap-2">
                            <Label htmlFor="password">
                                {t('settings.security.new_password')}
                            </Label>
                            <PasswordInput
                                id="password"
                                name="password"
                                required
                                autoComplete="new-password"
                                passwordrules={passwordRules}
                            />
                            <InputError message={errors.password} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="password_confirmation">
                                {t('auth.confirm_password')}
                            </Label>
                            <PasswordInput
                                id="password_confirmation"
                                name="password_confirmation"
                                required
                                autoComplete="new-password"
                                passwordrules={passwordRules}
                            />
                            <InputError
                                message={errors.password_confirmation}
                            />
                        </div>

                        <Button
                            type="submit"
                            size="lg"
                            className="w-full"
                            disabled={processing}
                        >
                            {processing && <Spinner />}
                            {t('auth.reset_password_phone.submit')}
                        </Button>
                    </>
                )}
            </Form>

            <div className="grid gap-2">
                <ResendCodeButton
                    action={resend.form()}
                    availableIn={resendIn}
                />
                <TextLink href={request()} className="mx-auto block text-sm">
                    {t('auth.reset_password_phone.start_over')}
                </TextLink>
            </div>
        </>
    );
}

ResetPasswordPhone.layout = {
    title: 'auth.reset_password_phone.title',
    description: 'auth.reset_password_phone.description',
};
