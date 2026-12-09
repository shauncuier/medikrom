import { Form, Head } from '@inertiajs/react';
import MemberController from '@/actions/App/Http/Controllers/Workspaces/MemberController';
import PracticeSettingsController from '@/actions/App/Http/Controllers/Workspaces/PracticeSettingsController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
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
import { useT } from '@/lib/i18n';
import { edit } from '@/routes/practice';

type Props = {
    practiceName: string;
    maxLength: number;
    canEdit: boolean;
};

export default function Practice({ practiceName, maxLength, canEdit }: Props) {
    const t = useT();

    return (
        <>
            <Head title={t('practice.title')} />

            <h1 className="sr-only">{t('practice.title')}</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title={t('practice.heading')}
                    description={t('practice.description')}
                />

                {canEdit ? (
                    <Form
                        {...PracticeSettingsController.update.form()}
                        options={{ preserveScroll: true }}
                        className="space-y-4"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="practice_name">
                                        {t('practice.name')}
                                    </Label>
                                    <Input
                                        id="practice_name"
                                        name="practice_name"
                                        defaultValue={practiceName}
                                        maxLength={maxLength}
                                        required
                                        className="min-h-11"
                                    />
                                    <InputError
                                        message={errors.practice_name}
                                    />
                                </div>
                                <Button
                                    type="submit"
                                    className="min-h-11"
                                    disabled={processing}
                                >
                                    {t('common.save')}
                                </Button>
                            </>
                        )}
                    </Form>
                ) : (
                    <p className="font-medium">{practiceName}</p>
                )}
            </div>

            <div className="space-y-4">
                <Heading
                    variant="small"
                    title={t('staff.leave')}
                    description={t('staff.leave_body')}
                />
                <Dialog>
                    <DialogTrigger asChild>
                        <Button variant="destructive" className="min-h-11">
                            {t('staff.leave')}
                        </Button>
                    </DialogTrigger>
                    <DialogContent>
                        <DialogTitle>{t('staff.leave_title')}</DialogTitle>
                        <DialogDescription>
                            {t('staff.leave_body')}
                        </DialogDescription>
                        <Form {...MemberController.leave.form()}>
                            {({ processing, errors }) => (
                                <>
                                    <InputError message={errors.member} />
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
                                            {t('staff.leave')}
                                        </Button>
                                    </DialogFooter>
                                </>
                            )}
                        </Form>
                    </DialogContent>
                </Dialog>
            </div>
        </>
    );
}

Practice.layout = {
    breadcrumbs: [
        {
            title: 'practice.title',
            href: edit(),
        },
    ],
};
