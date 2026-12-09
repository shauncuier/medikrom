import { Form } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { Button } from '@/components/ui/button';
import { toBanglaDigits, useLocale, useT } from '@/lib/i18n';
import type { RouteFormDefinition } from '@/wayfinder';

type Props = {
    action: RouteFormDefinition<'post'>;
    /** Seconds until the server accepts another send. */
    availableIn: number;
};

/** "Send a new code" with a countdown; the server enforces the same wait. */
export default function ResendCodeButton({ action, availableIn }: Props) {
    const t = useT();
    const locale = useLocale();
    const [seconds, setSeconds] = useState(availableIn);

    useEffect(() => setSeconds(availableIn), [availableIn]);

    useEffect(() => {
        if (seconds <= 0) {
            return;
        }

        const timer = window.setTimeout(() => setSeconds(seconds - 1), 1000);

        return () => window.clearTimeout(timer);
    }, [seconds]);

    const shown = locale === 'bn' ? toBanglaDigits(seconds) : String(seconds);

    return (
        <Form {...action} options={{ preserveScroll: true }}>
            {({ processing }) => (
                <Button
                    type="submit"
                    variant="link"
                    className="min-h-11 w-full"
                    disabled={processing || seconds > 0}
                    aria-live="polite"
                >
                    {seconds > 0
                        ? t('auth.verify_phone.resend_in', { seconds: shown })
                        : t('auth.verify_phone.resend')}
                </Button>
            )}
        </Form>
    );
}
