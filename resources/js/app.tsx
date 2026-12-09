import { createInertiaApp, router } from '@inertiajs/react';
import { Toaster } from '@/components/ui/sonner';
import { TooltipProvider } from '@/components/ui/tooltip';
import { initializeTheme } from '@/hooks/use-appearance';
import AppLayout from '@/layouts/app-layout';
import AuthLayout from '@/layouts/auth-layout';
import SettingsLayout from '@/layouts/settings/layout';
import { sendTenantHeader } from '@/lib/tenant-header';

const appName = import.meta.env.VITE_APP_NAME || 'Medikrom';

sendTenantHeader();

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => {
        switch (true) {
            case name === 'welcome':
            case name === 'dev/components':
                return null;
            case name.startsWith('auth/'):
            case name.startsWith('invitations/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [AppLayout, SettingsLayout];
            default:
                return AppLayout;
        }
    },
    strictMode: true,
    withApp(app) {
        return (
            <TooltipProvider delayDuration={0}>
                {app}
                <Toaster />
            </TooltipProvider>
        );
    },
    progress: {
        // Injected into a <style> block, so the token follows light/dark.
        color: 'var(--primary)',
    },
});

// The blade view sets <html lang> once; a language switch is an Inertia visit, so keep it in step.
// `success` covers the switch (a redirect back to the same URL replaces history and fires no
// `navigate`); `navigate` covers back/forward.
router.on('success', (event) => {
    document.documentElement.lang = event.detail.page.props.locale;
});
router.on('navigate', (event) => {
    document.documentElement.lang = event.detail.page.props.locale;
});

// This will set light / dark mode on load...
initializeTheme();
