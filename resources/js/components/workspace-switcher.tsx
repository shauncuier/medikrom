import { router, usePage } from '@inertiajs/react';
import { Check, ChevronsUpDown } from 'lucide-react';
import CurrentWorkspaceController from '@/actions/App/Http/Controllers/CurrentWorkspaceController';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useT } from '@/lib/i18n';
import type { Workspace } from '@/types';

export function WorkspaceSwitcher() {
    const { workspace, workspaces } = usePage().props;

    return (
        <WorkspaceSwitcherMenu
            workspace={workspace}
            workspaces={workspaces}
            onChoose={(id) =>
                router.post(CurrentWorkspaceController.store().url, {
                    workspace: id,
                })
            }
        />
    );
}

export function WorkspaceSwitcherMenu({
    workspace,
    workspaces,
    onChoose,
}: {
    workspace: Workspace | null;
    workspaces: Workspace[];
    onChoose: (id: string) => void;
}) {
    const t = useT();

    if (workspaces.length === 0) {
        return null;
    }

    const choose = (id: string) => {
        if (id !== workspace?.id) {
            onChoose(id);
        }
    };

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button
                    type="button"
                    variant="outline"
                    className="min-h-11 max-w-56 justify-between gap-2 px-3"
                >
                    <span className="sr-only">{t('workspaces.switch')}</span>
                    <span className="flex min-w-0 flex-col items-start text-left leading-tight">
                        <span className="w-full truncate text-sm">
                            {workspace?.name ?? t('workspaces.select')}
                        </span>
                        {workspace && (
                            <span className="text-xs font-normal text-muted-foreground">
                                {t(`workspaces.roles.${workspace.role}`)}
                            </span>
                        )}
                    </span>
                    <ChevronsUpDown className="size-4 shrink-0 opacity-60" />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="start" className="min-w-60">
                <DropdownMenuLabel>{t('workspaces.switch')}</DropdownMenuLabel>
                <DropdownMenuSeparator />
                {workspaces.map((item) => (
                    <DropdownMenuItem
                        key={item.id}
                        className="min-h-11 justify-between gap-3"
                        onSelect={() => choose(item.id)}
                    >
                        <span className="flex min-w-0 flex-col">
                            <span className="truncate">{item.name}</span>
                            <span className="text-xs text-muted-foreground">
                                {t(`workspaces.roles.${item.role}`)}
                            </span>
                        </span>
                        {item.id === workspace?.id && (
                            <Check className="size-4 shrink-0" />
                        )}
                    </DropdownMenuItem>
                ))}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
