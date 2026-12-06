import { http, router } from '@inertiajs/react';
import CurrentWorkspaceController from '@/actions/App/Http/Controllers/CurrentWorkspaceController';
import { logout } from '@/routes';
import { update as updateLocale } from '@/routes/locale';

/**
 * Every request from a tab names the workspace that tab is showing (X-Tenant), so a
 * switch in another tab (which only moves the df_tenant cookie) cannot send this tab's
 * writes to a different workspace. The server still checks the membership.
 */

const HEADER = 'X-Tenant';

// Switching must use the new choice and never be blocked by an old or revoked
// workspace; locale and logout do not need a workspace at all.
const skipped = () =>
    new Set([
        CurrentWorkspaceController.store.url(),
        updateLocale.url(),
        logout.url(),
    ]);

let current: string | null = null;

const remember = (page: { props: { workspace: { id: string } | null } }) => {
    current = page.props.workspace?.id ?? null;
};

export function sendTenantHeader(): void {
    router.on('navigate', (event) => remember(event.detail.page));
    router.on('success', (event) => remember(event.detail.page));

    http.onRequest((config) => {
        if (current === null) {
            return config;
        }

        const url = new URL(config.url, window.location.origin);
        const headers = config.headers ?? {};

        if (
            url.origin !== window.location.origin ||
            skipped().has(url.pathname) ||
            HEADER in headers
        ) {
            return config;
        }

        return { ...config, headers: { ...headers, [HEADER]: current } };
    });
}
