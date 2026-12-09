import { Form, Head, Link } from '@inertiajs/react';
import { CircleAlert } from 'lucide-react';
import AcceptInvitationController from '@/actions/App/Http/Controllers/Workspaces/AcceptInvitationController';
import InputError from '@/components/input-error';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { useT } from '@/lib/i18n';
import { dashboard, login, register } from '@/routes';

type Props = {
    token: string | null;
    state: 'pending' | 'accepted' | 'expired' | 'revoked' | 'invalid';
    invitation: {
        workspace: string;
        recipient: string;
        channel: 'phone' | 'email';
        role: string;
    } | null;
    signedIn: boolean;
    matches: boolean;
};

export default function AcceptInvitation({
    token,
    state,
    invitation,
    signedIn,
    matches,
}: Props) {
    const t = useT();

    if (state !== 'pending' || invitation === null || token === null) {
        return (
            <>
                <Head title={t('invitations.title')} />
                <Alert>
                    <CircleAlert aria-hidden="true" />
                    <AlertDescription>
                        {t(`invitations.states.${state}`)}
                    </AlertDescription>
                </Alert>
                {signedIn && (
                    <Button asChild variant="outline" className="min-h-11">
                        <Link href={dashboard()}>
                            {t('invitations.go_dashboard')}
                        </Link>
                    </Button>
                )}
            </>
        );
    }

    const role = t(`staff.roles.${invitation.role}.title`);

    return (
        <>
            <Head title={t('invitations.title')} />

            <div className="flex flex-col gap-4 rounded-lg border bg-card p-4">
                <h2 className="text-lg font-semibold">
                    {t('invitations.heading', {
                        workspace: invitation.workspace,
                    })}
                </h2>
                <p className="text-sm">
                    {t('invitations.body', {
                        workspace: invitation.workspace,
                        role,
                    })}
                </p>
                <p className="text-sm text-muted-foreground">
                    {t(`staff.roles.${invitation.role}.body`)}
                </p>
                <p className="text-sm font-medium">
                    {t('invitations.sent_to', {
                        recipient: invitation.recipient,
                    })}
                </p>
            </div>

            {!signedIn && (
                <div className="flex flex-col gap-3">
                    <p className="text-sm text-muted-foreground">
                        {t('invitations.sign_in_body')}
                    </p>
                    <Button asChild className="min-h-11">
                        <Link href={register()}>
                            {t('invitations.sign_up')}
                        </Link>
                    </Button>
                    <Button asChild variant="outline" className="min-h-11">
                        <Link href={login()}>{t('invitations.sign_in')}</Link>
                    </Button>
                </div>
            )}

            {signedIn && (
                <Form
                    {...AcceptInvitationController.store.form(token)}
                    className="flex flex-col gap-3"
                >
                    {({ processing, errors }) => (
                        <>
                            {!matches && (
                                <p className="text-sm text-warning-text">
                                    {t('invitations.mismatch')}
                                </p>
                            )}
                            <InputError message={errors.invitation} />
                            <Button
                                type="submit"
                                className="min-h-11"
                                disabled={processing}
                            >
                                {processing && <Spinner />}
                                {processing
                                    ? t('invitations.joining')
                                    : t('invitations.join')}
                            </Button>
                        </>
                    )}
                </Form>
            )}
        </>
    );
}

AcceptInvitation.layout = {
    title: 'invitations.title',
};
