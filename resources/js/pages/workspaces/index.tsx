import { Form, Head } from '@inertiajs/react';
import CurrentWorkspaceController from '@/actions/App/Http/Controllers/CurrentWorkspaceController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { index } from '@/routes/workspaces';
import type { Workspace } from '@/types';

export default function Workspaces({
    workspaces,
}: {
    workspaces: Workspace[];
}) {
    return (
        <>
            <Head title="Choose a workspace" />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title="Choose a workspace"
                    description="Pick the clinic or practice you want to work in"
                />

                {workspaces.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        You are not a member of any workspace yet.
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
                                            <Button
                                                type="submit"
                                                variant="outline"
                                                className="w-full justify-between"
                                                disabled={processing}
                                            >
                                                <span>{workspace.name}</span>
                                                <span className="text-xs text-muted-foreground">
                                                    {workspace.role}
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
            title: 'Workspaces',
            href: index(),
        },
    ],
};
