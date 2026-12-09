import { Form, Head } from '@inertiajs/react';
import { Bell } from 'lucide-react';
import NotificationController from '@/actions/App/Http/Controllers/NotificationController';
import ReadAllNotificationsController from '@/actions/App/Http/Controllers/ReadAllNotificationsController';
import { EmptyState } from '@/components/empty-state';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { index } from '@/routes/notifications';
import type { InboxNotification } from '@/types';

export default function Notifications({
    notifications,
}: {
    notifications: InboxNotification[];
}) {
    const t = useT();
    const hasUnread = notifications.some((notification) => !notification.read);

    return (
        <>
            <Head title={t('notifications.title')} />

            <div className="flex flex-col gap-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title={t('notifications.title')}
                        description={t('notifications.description')}
                    />
                    {hasUnread && (
                        <Form
                            {...ReadAllNotificationsController.store.form()}
                            options={{ preserveScroll: true }}
                        >
                            {({ processing }) => (
                                <Button
                                    type="submit"
                                    variant="outline"
                                    className="min-h-11"
                                    disabled={processing}
                                >
                                    {t('notifications.mark_all_read')}
                                </Button>
                            )}
                        </Form>
                    )}
                </div>

                {notifications.length === 0 ? (
                    <EmptyState
                        icon={Bell}
                        title={t('notifications.empty_title')}
                        body={t('notifications.empty_body')}
                    />
                ) : (
                    <ul
                        aria-label={t('notifications.list_label')}
                        className="flex flex-col divide-y divide-border rounded-lg border border-border bg-card"
                    >
                        {notifications.map((notification) => (
                            <li
                                key={notification.id}
                                className={cn(
                                    'flex flex-col gap-3 p-4 sm:flex-row sm:items-start sm:justify-between',
                                    !notification.read && 'bg-muted/50',
                                )}
                            >
                                <div className="flex min-w-0 flex-col gap-1">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <p
                                            id={`notification-title-${notification.id}`}
                                            className="font-semibold break-words text-foreground"
                                        >
                                            {notification.title}
                                        </p>
                                        {!notification.read && (
                                            <Badge variant="info">
                                                {t('notifications.unread')}
                                            </Badge>
                                        )}
                                    </div>
                                    <p className="text-sm break-words text-foreground">
                                        {notification.body}
                                    </p>
                                    {notification.created_at && (
                                        <time
                                            dateTime={notification.created_at}
                                            className="text-sm text-muted-foreground"
                                        >
                                            {notification.created_ago}
                                        </time>
                                    )}
                                </div>
                                {!notification.read && (
                                    <Form
                                        {...NotificationController.update.form(
                                            notification.id,
                                        )}
                                        options={{ preserveScroll: true }}
                                    >
                                        {({ processing }) => (
                                            <Button
                                                type="submit"
                                                variant="ghost"
                                                className="min-h-11 shrink-0"
                                                aria-describedby={`notification-title-${notification.id}`}
                                                disabled={processing}
                                            >
                                                {t('notifications.mark_read')}
                                            </Button>
                                        )}
                                    </Form>
                                )}
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </>
    );
}

Notifications.layout = {
    breadcrumbs: [
        {
            title: 'notifications.title',
            href: index(),
        },
    ],
};
