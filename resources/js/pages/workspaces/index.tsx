import { Form, Head } from '@inertiajs/react';
import CurrentWorkspaceController from '@/actions/App/Http/Controllers/CurrentWorkspaceController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { useT } from '@/lib/i18n';
import { index } from '@/routes/workspaces';
import type { Workspace } from '@/types';

export default function Workspaces({
    workspaces,
}: {
    workspaces: Workspace[];
}) {
    const t = useT();

    return (
        <>
            <Head title={t('workspaces.choose_title')} />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title={t('workspaces.choose_title')}
                    description={t('workspaces.choose_description')}
                />

                {workspaces.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        {t('workspaces.none')}
                    </p>
                ) : (
                    <ul className="flex flex-col gap-2">
                        {workspaces.map((workspace) => (
                            <li key={workspace.id}>
                                <Form
                                    {...CurrentWorkspaceController.store.form()}
                                >
                                    {({ processing, errors }) => (
                                        <>
                                            <input
                                                type="hidden"
                                                name="workspace"
                                                value={workspace.id}
                                            />
                                            <input
                                                type="hidden"
                                                name="from"
                                                value="picker"
                                            />
                                            <Button
                                                type="submit"
                                                variant="outline"
                                                className="min-h-11 w-full justify-between"
                                                disabled={processing}
                                            >
                                                <span>{workspace.name}</span>
                                                <span className="text-xs text-muted-foreground">
                                                    {t(
                                                        `workspaces.roles.${workspace.role}`,
                                                    )}
                                                </span>
                                            </Button>
                                            <InputError
                                                message={errors.workspace}
                                            />
                                        </>
                                    )}
                                </Form>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </>
    );
}

Workspaces.layout = {
    breadcrumbs: [
        {
            title: 'workspaces.title',
            href: index(),
        },
    ],
};
