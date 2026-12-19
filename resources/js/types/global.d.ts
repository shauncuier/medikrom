import type { Auth } from '@/types/auth';
import type { Locale, Translations } from '@/types/i18n';
import type { Workspace } from '@/types/workspace';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            locale: Locale;
            translations: Translations;
            auth: Auth;
            workspace: Workspace | null;
            workspaces: Workspace[];
            permissions: string[];
            isPracticeDoctor: boolean;
            isSuperAdmin: boolean;
            unreadNotifications: number | null;
            sidebarOpen: boolean;
            [key: string]: unknown;
        };
    }
}
