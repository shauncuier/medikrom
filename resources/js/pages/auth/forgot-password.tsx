// Components
import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { useT } from '@/lib/i18n';
import { login } from '@/routes';
import { email } from '@/routes/password';
import { send as sendPhoneCode } from '@/routes/password/phone';

/**
 * One field: an email gets Fortify's reset link, anything else is treated as a mobile number and
 * gets an SMS code. The server answers the same whether or not the account exists.
 */
export default function ForgotPassword({ status }: { status?: string }) {
    const t = useT();
    const form = useForm({ login: '', email: '', phone: '' });
    const error = form.errors.email ?? form.errors.phone ?? form.errors.login;

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        const value = form.data.login.trim();
        const isEmail = value.includes('@');

        form.transform(() => (isEmail ? { email: value } : { phone: value }));
        form.post(isEmail ? email.url() : sendPhoneCode.url());
    }

    return (
        <>
            <Head title={t('auth.forgot_password.title')} />

            {status && (
                <div
                    role="status"
                    className="mb-4 text-center text-sm font-medium text-success"
                >
                    {status}
                </div>
            )}

            <div className="space-y-6">
                <form onSubmit={submit}>
                    <div className="grid gap-2">
                        <Label htmlFor="login">{t('auth.login_field')}</Label>
                        <Input
                            id="login"
                            type="text"
                            name="login"
                            value={form.data.login}
                            onChange={(event) =>
                                form.setData('login', event.target.value)
                            }
                            autoComplete="username"
                            autoCapitalize="none"
                            spellCheck={false}
                            autoFocus
                            required
                            placeholder={t('auth.login_placeholder')}
                            aria-invalid={Boolean(error) || undefined}
                            aria-describedby="login-error"
                        />

                        <InputError
                            id="login-error"
                            role="alert"
                            message={error}
                        />
                    </div>

                    <div className="my-6 flex items-center justify-start">
                        <Button
                            className="w-full"
                            disabled={form.processing}
                            data-test="email-password-reset-link-button"
                        >
                            {form.processing && <Spinner />}
                            {t('auth.forgot_password.submit')}
                        </Button>
                    </div>
                </form>

                <div className="space-x-1 text-center text-sm text-muted-foreground">
                    <span>{t('auth.forgot_password.return_to')}</span>
                    <TextLink href={login()}>
                        {t('auth.forgot_password.log_in')}
                    </TextLink>
                </div>
            </div>
        </>
    );
}

ForgotPassword.layout = {
    title: 'auth.forgot_password.title',
    description: 'auth.forgot_password.description',
};
