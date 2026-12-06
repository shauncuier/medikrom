import { Head } from '@inertiajs/react';
import {
    CircleAlert,
    Inbox,
    Info,
    TriangleAlert,
    UserPlus,
} from 'lucide-react';
import { useId, useState } from 'react';
import type { ReactNode } from 'react';
import { toast } from 'sonner';
import { EmptyState } from '@/components/empty-state';
import { LanguageSwitcher } from '@/components/language-switcher';
import {
    QueueStatusBadge,
    queueStatuses,
} from '@/components/queue-status-badge';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import {
    InputOTP,
    InputOTPGroup,
    InputOTPSlot,
} from '@/components/ui/input-otp';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Skeleton } from '@/components/ui/skeleton';
import { Spinner } from '@/components/ui/spinner';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import { WorkspaceSwitcherMenu } from '@/components/workspace-switcher';
import { useAppearance } from '@/hooks/use-appearance';
import { translate } from '@/lib/i18n';
import type { Workspace } from '@/types';
import type { Translations } from '@/types/i18n';

const demoWorkspaces: Workspace[] = [
    { id: 'demo-clinic', type: 'org', name: 'Demo Clinic', role: 'DOCTOR' },
    {
        id: 'demo-practice',
        type: 'practice',
        name: 'Dr. Rahman Chamber',
        role: 'PRACTICE_OWNER',
    },
];

const swatches = [
    { token: 'background', classes: 'bg-background text-foreground' },
    { token: 'card', classes: 'bg-card text-card-foreground' },
    { token: 'muted', classes: 'bg-muted text-muted-foreground' },
    { token: 'primary', classes: 'bg-primary text-primary-foreground' },
    { token: 'secondary', classes: 'bg-secondary text-secondary-foreground' },
    { token: 'accent', classes: 'bg-accent text-accent-foreground' },
    { token: 'success', classes: 'bg-success text-success-foreground' },
    { token: 'warning', classes: 'bg-warning text-warning-foreground' },
    {
        token: 'destructive',
        classes: 'bg-destructive text-destructive-foreground',
    },
    { token: 'info', classes: 'bg-info text-info-foreground' },
    { token: 'destructive-text', classes: 'bg-card text-destructive-text' },
    { token: 'warning-text', classes: 'bg-card text-warning-text' },
];

function Section({ title, children }: { title: string; children: ReactNode }) {
    const id = useId();

    return (
        <section aria-labelledby={id} className="flex flex-col gap-3">
            <h2 id={id} className="text-xl font-semibold">
                {title}
            </h2>
            {children}
        </section>
    );
}

function Row({ children }: { children: ReactNode }) {
    return <div className="flex flex-wrap items-center gap-3">{children}</div>;
}

export default function Components({ strings }: { strings: Translations }) {
    const { resolvedAppearance, updateAppearance } = useAppearance();
    const [workspace, setWorkspace] = useState<Workspace>(demoWorkspaces[0]);
    const nameId = useId();
    const nameHelpId = useId();
    const phoneId = useId();
    const phoneErrorId = useId();
    const otpId = useId();
    const checkId = useId();
    const selectId = useId();
    const toggleId = useId();
    const d = (key: string) => translate(strings, key);

    return (
        <>
            <Head title={d('title')} />
            <div className="min-h-screen bg-background text-foreground">
                <main className="mx-auto flex w-full max-w-3xl flex-col gap-10 px-4 py-8 sm:px-6">
                    <header className="flex flex-col gap-3">
                        <h1 className="text-2xl font-semibold">{d('title')}</h1>
                        <p className="text-sm text-muted-foreground">
                            {d('description')}
                        </p>
                        <div
                            role="group"
                            aria-label={d('appearance')}
                            className="flex flex-wrap items-center gap-3"
                        >
                            <span
                                className="text-sm font-medium"
                                aria-hidden="true"
                            >
                                {d('appearance')}
                            </span>
                            {(['light', 'dark'] as const).map((mode) => (
                                <Button
                                    key={mode}
                                    type="button"
                                    variant="outline"
                                    className="min-h-11"
                                    aria-pressed={resolvedAppearance === mode}
                                    data-active={resolvedAppearance === mode}
                                    onClick={() => updateAppearance(mode)}
                                >
                                    {d(mode)}
                                </Button>
                            ))}
                        </div>
                        <LanguageSwitcher />
                    </header>

                    <Section title={d('sections.buttons')}>
                        <Row>
                            <Button className="min-h-11">
                                {d('buttons.primary')}
                            </Button>
                            <Button variant="secondary" className="min-h-11">
                                {d('buttons.secondary')}
                            </Button>
                            <Button variant="outline" className="min-h-11">
                                {d('buttons.outline')}
                            </Button>
                            <Button variant="ghost" className="min-h-11">
                                {d('buttons.ghost')}
                            </Button>
                            <Button variant="destructive" className="min-h-11">
                                {d('buttons.destructive')}
                            </Button>
                            <Button variant="link" className="min-h-11">
                                {d('buttons.link')}
                            </Button>
                        </Row>
                        <Row>
                            <Button size="sm" className="min-h-11">
                                {d('buttons.small')}
                            </Button>
                            <Button className="min-h-11">
                                {d('buttons.default')}
                            </Button>
                            <Button size="lg">{d('buttons.large')}</Button>
                            <Button
                                className="pointer-events-none min-h-11"
                                aria-busy="true"
                                aria-disabled="true"
                                tabIndex={-1}
                            >
                                <Spinner />
                                {d('buttons.saving')}
                            </Button>
                        </Row>
                    </Section>

                    <Section title={d('sections.inputs')}>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="flex flex-col gap-1.5">
                                <Label htmlFor={nameId}>
                                    {d('inputs.label')}
                                </Label>
                                <Input
                                    id={nameId}
                                    className="h-11"
                                    placeholder={d('inputs.placeholder')}
                                    aria-describedby={nameHelpId}
                                />
                                <p
                                    id={nameHelpId}
                                    className="text-sm text-muted-foreground"
                                >
                                    {d('inputs.helper')}
                                </p>
                            </div>
                            <div className="flex flex-col gap-1.5">
                                <Label htmlFor={phoneId}>
                                    {d('inputs.error_label')}
                                </Label>
                                <Input
                                    id={phoneId}
                                    className="h-11"
                                    defaultValue="0171"
                                    aria-invalid="true"
                                    aria-describedby={phoneErrorId}
                                />
                                <p
                                    id={phoneErrorId}
                                    className="flex items-center gap-1.5 text-sm text-destructive-text"
                                >
                                    <CircleAlert
                                        className="size-4 shrink-0"
                                        aria-hidden="true"
                                    />
                                    {d('inputs.error')}
                                </p>
                            </div>
                        </div>
                    </Section>

                    <Section title={d('sections.otp')}>
                        <div className="flex flex-col gap-1.5">
                            <Label htmlFor={otpId}>{d('otp.label')}</Label>
                            <InputOTP
                                id={otpId}
                                maxLength={6}
                                inputMode="numeric"
                            >
                                <InputOTPGroup>
                                    {Array.from({ length: 6 }, (_, index) => (
                                        <InputOTPSlot
                                            key={index}
                                            index={index}
                                            className="size-11"
                                        />
                                    ))}
                                </InputOTPGroup>
                            </InputOTP>
                        </div>
                    </Section>

                    <Section title={d('sections.checkbox')}>
                        <div className="flex min-h-11 items-center gap-3">
                            <Checkbox id={checkId} className="size-5" />
                            <Label htmlFor={checkId}>
                                {d('checkbox.label')}
                            </Label>
                        </div>
                    </Section>

                    <Section title={d('sections.select')}>
                        <div className="flex max-w-sm flex-col gap-1.5">
                            <Label htmlFor={selectId}>
                                {d('select.label')}
                            </Label>
                            <Select>
                                <SelectTrigger
                                    id={selectId}
                                    className="h-11 w-full"
                                >
                                    <SelectValue
                                        placeholder={d('select.placeholder')}
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    {['new', 'follow_up', 'report'].map(
                                        (key) => (
                                            <SelectItem
                                                key={key}
                                                value={key}
                                                className="min-h-11"
                                            >
                                                {d(`select.${key}`)}
                                            </SelectItem>
                                        ),
                                    )}
                                </SelectContent>
                            </Select>
                        </div>
                    </Section>

                    <Section title={d('sections.toggle_group')}>
                        <div className="flex flex-col gap-1.5">
                            <span id={toggleId} className="text-sm font-medium">
                                {d('toggle.label')}
                            </span>
                            <ToggleGroup
                                type="single"
                                variant="outline"
                                defaultValue="walk_in"
                                aria-labelledby={toggleId}
                                className="w-fit"
                            >
                                {['walk_in', 'phone', 'online'].map((key) => (
                                    <ToggleGroupItem
                                        key={key}
                                        value={key}
                                        className="h-11 px-4"
                                    >
                                        {d(`toggle.${key}`)}
                                    </ToggleGroupItem>
                                ))}
                            </ToggleGroup>
                        </div>
                    </Section>

                    <Section title={d('sections.badges')}>
                        <Row>
                            {(
                                [
                                    'default',
                                    'secondary',
                                    'outline',
                                    'info',
                                    'success',
                                    'warning',
                                    'destructive',
                                    'muted',
                                ] as const
                            ).map((variant) => (
                                <Badge key={variant} variant={variant}>
                                    {d(`badges.${variant}`)}
                                </Badge>
                            ))}
                        </Row>
                    </Section>

                    <Section title={d('sections.queue')}>
                        <Row>
                            {queueStatuses.map((status) => (
                                <QueueStatusBadge
                                    key={status}
                                    status={status}
                                />
                            ))}
                        </Row>
                    </Section>

                    <Section title={d('sections.card')}>
                        <Card className="max-w-md shadow-none">
                            <CardHeader>
                                <CardTitle>{d('card.title')}</CardTitle>
                                <CardDescription>
                                    {d('card.description')}
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                <p className="text-sm">{d('card.body')}</p>
                            </CardContent>
                            <CardFooter>
                                <Button className="min-h-11">
                                    {d('card.action')}
                                </Button>
                            </CardFooter>
                        </Card>
                    </Section>

                    <Section title={d('sections.alerts')}>
                        <Alert>
                            <Info aria-hidden="true" />
                            <AlertTitle>{d('alerts.default_title')}</AlertTitle>
                            <AlertDescription>
                                {d('alerts.default_body')}
                            </AlertDescription>
                        </Alert>
                        <Alert variant="destructive">
                            <TriangleAlert aria-hidden="true" />
                            <AlertTitle>
                                {d('alerts.destructive_title')}
                            </AlertTitle>
                            <AlertDescription>
                                {d('alerts.destructive_body')}
                            </AlertDescription>
                        </Alert>
                    </Section>

                    <Section title={d('sections.toasts')}>
                        <Row>
                            <Button
                                variant="outline"
                                className="min-h-11"
                                onClick={() =>
                                    toast.success(d('toasts.success_message'))
                                }
                            >
                                {d('toasts.success')}
                            </Button>
                            <Button
                                variant="outline"
                                className="min-h-11"
                                onClick={() =>
                                    toast.error(d('toasts.error_message'), {
                                        duration: Infinity,
                                        closeButton: true,
                                    })
                                }
                            >
                                {d('toasts.error')}
                            </Button>
                            <Button
                                variant="outline"
                                className="min-h-11"
                                onClick={() =>
                                    toast(d('toasts.undo_message'), {
                                        duration: 6000,
                                        action: {
                                            label: d('toasts.undo_action'),
                                            onClick: () => undefined,
                                        },
                                    })
                                }
                            >
                                {d('toasts.undo')}
                            </Button>
                        </Row>
                    </Section>

                    <Section title={d('sections.skeleton')}>
                        <div className="flex max-w-md flex-col gap-2 motion-reduce:*:animate-none">
                            <Skeleton className="h-6 w-1/2" />
                            <Skeleton className="h-4 w-full" />
                            <Skeleton className="h-4 w-4/5" />
                        </div>
                    </Section>

                    <Section title={d('sections.empty')}>
                        <EmptyState
                            className="rounded-lg border border-border"
                            icon={Inbox}
                            title={d('empty.title')}
                            body={d('empty.body')}
                            action={
                                <Button size="lg">
                                    <UserPlus aria-hidden="true" />
                                    {d('empty.action')}
                                </Button>
                            }
                        />
                    </Section>

                    <Section title={d('sections.switchers')}>
                        <Row>
                            <WorkspaceSwitcherMenu
                                workspace={workspace}
                                workspaces={demoWorkspaces}
                                onChoose={(id) =>
                                    setWorkspace(
                                        demoWorkspaces.find(
                                            (item) => item.id === id,
                                        ) ?? demoWorkspaces[0],
                                    )
                                }
                            />
                            <LanguageSwitcher />
                        </Row>
                    </Section>

                    <Section title={d('sections.typography')}>
                        <div className="flex flex-col gap-2 break-words">
                            <p className="text-display">
                                {d('typography.display')}
                            </p>
                            <p className="text-2xl font-semibold">
                                {d('typography.h1')}
                            </p>
                            <p className="text-xl font-semibold">
                                {d('typography.h2')}
                            </p>
                            <p className="text-[1.0625rem] font-semibold">
                                {d('typography.h3')}
                            </p>
                            <p className="text-base">{d('typography.body')}</p>
                            <p className="text-sm">{d('typography.small')}</p>
                            <p className="text-xs font-medium">
                                {d('typography.caption')}
                            </p>
                            <p className="text-serial tabular-nums">
                                {d('typography.serial')} 18
                            </p>
                            <p className="text-base">
                                {d('typography.sample')}
                            </p>
                        </div>
                    </Section>

                    <Section title={d('sections.colours')}>
                        <ul
                            role="list"
                            className="grid list-none grid-cols-2 gap-2 sm:grid-cols-3"
                        >
                            {swatches.map(({ token, classes }) => (
                                <li
                                    key={token}
                                    className={`rounded-md border border-border p-3 text-sm font-medium ${classes}`}
                                >
                                    {token}
                                </li>
                            ))}
                        </ul>
                    </Section>
                </main>
            </div>
        </>
    );
}
