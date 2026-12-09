import { Form, Head } from '@inertiajs/react';
import InvitationController from '@/actions/App/Http/Controllers/Workspaces/InvitationController';
import MemberController from '@/actions/App/Http/Controllers/Workspaces/MemberController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { RoleCard } from '@/components/role-card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { useLocale, useT } from '@/lib/i18n';
import { index } from '@/routes/staff';

type Member = {
    id: string;
    name: string;
    contact: string;
    role: string;
    isYou: boolean;
    isFounder: boolean;
};

type Invitation = {
    id: string;
    recipient: string;
    channel: 'phone' | 'email';
    role: string;
    state: 'pending' | 'expired';
    expiresAt: string;
};

type Props = {
    practiceName: string;
    members: Member[];
    invitations: Invitation[];
    roles: string[];
    inviteRoles: string[];
};

function formatDate(iso: string, locale: string): string {
    return new Intl.DateTimeFormat(locale === 'bn' ? 'bn-BD' : 'en-GB', {
        weekday: 'short',
        day: 'numeric',
        month: 'short',
        timeZone: 'Asia/Dhaka',
    }).format(new Date(iso));
}

function MemberRow({ member }: { member: Member }) {
    const t = useT();
    const nextRole =
        member.role === 'PRACTICE_OWNER' ? 'RECEPTIONIST' : 'PRACTICE_OWNER';

    return (
        <li className="flex flex-col gap-3 p-4">
            <div className="flex flex-wrap items-start justify-between gap-2">
                <div className="min-w-0">
                    <p className="flex flex-wrap items-center gap-2 font-medium">
                        <span>{member.name}</span>
                        {member.isYou && (
                            <Badge variant="muted">{t('staff.you')}</Badge>
                        )}
                        {member.isFounder && (
                            <Badge variant="muted">{t('staff.founder')}</Badge>
                        )}
                    </p>
                    <p className="text-sm text-muted-foreground" dir="ltr">
                        {member.contact}
                    </p>
                </div>
                <Badge
                    variant={
                        member.role === 'PRACTICE_OWNER' ? 'info' : 'secondary'
                    }
                >
                    {t(`staff.roles.${member.role}.title`)}
                </Badge>
            </div>

            {member.isFounder ? (
                <p className="text-sm text-muted-foreground">
                    {t('staff.founder_help')}
                </p>
            ) : (
                <div className="flex flex-wrap gap-2">
                    <Form
                        {...MemberController.update.form(member.id)}
                        options={{ preserveScroll: true }}
                        errorBag={`member-${member.id}`}
                    >
                        {({ processing, errors }) => (
                            <>
                                <input
                                    type="hidden"
                                    name="role"
                                    value={nextRole}
                                />
                                <Button
                                    type="submit"
                                    variant="outline"
                                    size="sm"
                                    className="min-h-11"
                                    disabled={processing}
                                    aria-label={`${t(
                                        nextRole === 'PRACTICE_OWNER'
                                            ? 'staff.make_owner'
                                            : 'staff.make_receptionist',
                                    )}: ${member.name}`}
                                >
                                    {t(
                                        nextRole === 'PRACTICE_OWNER'
                                            ? 'staff.make_owner'
                                            : 'staff.make_receptionist',
                                    )}
                                </Button>
                                <InputError message={errors.member} />
                            </>
                        )}
                    </Form>

                    {!member.isYou && (
                        <Dialog>
                            <DialogTrigger asChild>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    className="min-h-11 text-destructive-text"
                                    aria-label={t('staff.remove_label', {
                                        name: member.name,
                                    })}
                                >
                                    {t('staff.remove')}
                                </Button>
                            </DialogTrigger>
                            <DialogContent>
                                <DialogTitle>
                                    {t('staff.remove_title', {
                                        name: member.name,
                                    })}
                                </DialogTitle>
                                <DialogDescription>
                                    {t('staff.remove_body')}
                                </DialogDescription>
                                <Form
                                    {...MemberController.destroy.form(
                                        member.id,
                                    )}
                                    options={{ preserveScroll: true }}
                                    errorBag={`remove-${member.id}`}
                                >
                                    {({ processing, errors }) => (
                                        <>
                                            <InputError
                                                message={errors.member}
                                            />
                                            <DialogFooter className="gap-2">
                                                <DialogClose asChild>
                                                    <Button
                                                        variant="secondary"
                                                        className="min-h-11"
                                                    >
                                                        {t('common.cancel')}
                                                    </Button>
                                                </DialogClose>
                                                <Button
                                                    type="submit"
                                                    variant="destructive"
                                                    className="min-h-11"
                                                    disabled={processing}
                                                >
                                                    {t('staff.remove')}
                                                </Button>
                                            </DialogFooter>
                                        </>
                                    )}
                                </Form>
                            </DialogContent>
                        </Dialog>
                    )}
                </div>
            )}
        </li>
    );
}

function InvitationRow({ invitation }: { invitation: Invitation }) {
    const t = useT();
    const locale = useLocale();

    return (
        <li className="flex flex-col gap-3 p-4">
            <div className="flex flex-wrap items-start justify-between gap-2">
                <div className="min-w-0">
                    <p className="font-medium" dir="ltr">
                        {invitation.recipient}
                    </p>
                    <p className="text-sm text-muted-foreground">
                        {t(`staff.roles.${invitation.role}.title`)}
                    </p>
                </div>
                {invitation.state === 'expired' ? (
                    <Badge variant="warning">{t('staff.expired')}</Badge>
                ) : (
                    <Badge variant="muted">
                        {t('staff.expires', {
                            date: formatDate(invitation.expiresAt, locale),
                        })}
                    </Badge>
                )}
            </div>

            <Form
                {...InvitationController.resend.form(invitation.id)}
                options={{ preserveScroll: true }}
                errorBag={`resend-${invitation.id}`}
                resetOnSuccess
                className="flex flex-col gap-2"
            >
                {({ processing, errors }) => (
                    <>
                        <Label
                            htmlFor={`resend-${invitation.id}`}
                            className="text-sm"
                        >
                            {t('staff.resend_label', {
                                recipient: invitation.recipient,
                            })}
                        </Label>
                        <p
                            id={`resend-help-${invitation.id}`}
                            className="text-sm text-muted-foreground"
                        >
                            {t('staff.resend_help')}
                        </p>
                        <div className="flex flex-col gap-2 sm:flex-row">
                            <Input
                                id={`resend-${invitation.id}`}
                                name="contact"
                                inputMode={
                                    invitation.channel === 'phone'
                                        ? 'tel'
                                        : 'email'
                                }
                                autoComplete="off"
                                dir="ltr"
                                required
                                aria-describedby={`resend-help-${invitation.id}`}
                                className="min-h-11"
                            />
                            <Button
                                type="submit"
                                variant="outline"
                                className="min-h-11"
                                disabled={processing}
                            >
                                {t('staff.resend')}
                            </Button>
                        </div>
                        <InputError message={errors.contact} />
                    </>
                )}
            </Form>

            <Form
                {...InvitationController.destroy.form(invitation.id)}
                options={{ preserveScroll: true }}
            >
                {({ processing }) => (
                    <Button
                        type="submit"
                        variant="ghost"
                        size="sm"
                        className="min-h-11 text-destructive-text"
                        disabled={processing}
                        aria-label={t('staff.revoke_label', {
                            recipient: invitation.recipient,
                        })}
                    >
                        {t('staff.revoke')}
                    </Button>
                )}
            </Form>
        </li>
    );
}

export default function Staff({
    practiceName,
    members,
    invitations,
    roles,
    inviteRoles,
}: Props) {
    const t = useT();

    return (
        <>
            <Head title={t('staff.title')} />

            <h1 className="sr-only">{t('staff.title')}</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title={t('staff.invite.heading')}
                    description={t('staff.invite.description')}
                />

                <Form
                    {...InvitationController.store.form()}
                    options={{ preserveScroll: true }}
                    resetOnSuccess={['contact']}
                    className="space-y-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="contact">
                                    {t('staff.invite.contact')}
                                </Label>
                                <Input
                                    id="contact"
                                    name="contact"
                                    inputMode="tel"
                                    autoComplete="off"
                                    dir="ltr"
                                    required
                                    placeholder={t(
                                        'staff.invite.contact_placeholder',
                                    )}
                                    className="min-h-11"
                                />
                                <InputError message={errors.contact} />
                            </div>

                            <fieldset className="grid gap-2">
                                <legend className="mb-2 text-sm font-medium">
                                    {t('staff.invite.role')}
                                </legend>
                                {inviteRoles.map((role, position) => (
                                    <label
                                        key={role}
                                        className="flex cursor-pointer items-start gap-3 rounded-lg has-[:checked]:ring-2 has-[:checked]:ring-primary"
                                    >
                                        <input
                                            type="radio"
                                            name="role"
                                            value={role}
                                            defaultChecked={position === 0}
                                            className="sr-only"
                                        />
                                        <RoleCard
                                            role={role}
                                            className="w-full"
                                        />
                                    </label>
                                ))}
                                <InputError message={errors.role} />
                            </fieldset>

                            <Button
                                type="submit"
                                className="min-h-11 w-full sm:w-auto"
                                disabled={processing}
                            >
                                {processing && <Spinner />}
                                {processing
                                    ? t('staff.invite.sending')
                                    : t('staff.invite.submit')}
                            </Button>
                        </>
                    )}
                </Form>

                <section
                    className="space-y-3"
                    aria-labelledby="pending-heading"
                >
                    <h2
                        id="pending-heading"
                        className="text-base font-semibold"
                    >
                        {t('staff.pending')}
                    </h2>
                    {invitations.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            {t('staff.no_pending')}
                        </p>
                    ) : (
                        <ul className="divide-y rounded-lg border">
                            {invitations.map((invitation) => (
                                <InvitationRow
                                    key={invitation.id}
                                    invitation={invitation}
                                />
                            ))}
                        </ul>
                    )}
                </section>

                <section
                    className="space-y-3"
                    aria-labelledby="members-heading"
                >
                    <Heading
                        variant="small"
                        title={t('staff.heading', { practice: practiceName })}
                        description={t('staff.description')}
                    />
                    <h2 id="members-heading" className="sr-only">
                        {t('staff.members')}
                    </h2>
                    <ul className="divide-y rounded-lg border">
                        {members.map((member) => (
                            <MemberRow key={member.id} member={member} />
                        ))}
                    </ul>
                    <div className="grid gap-2 sm:grid-cols-2">
                        {roles.map((role) => (
                            <RoleCard key={role} role={role} />
                        ))}
                    </div>
                </section>
            </div>
        </>
    );
}

Staff.layout = {
    breadcrumbs: [
        {
            title: 'staff.title',
            href: index(),
        },
    ],
};
