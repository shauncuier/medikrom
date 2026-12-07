import { Link, usePage } from "@inertiajs/react";
import { Bell } from "lucide-react";
import { toBanglaDigits, useLocale, useT } from "@/lib/i18n";
import { cn } from "@/lib/utils";
import { index } from "@/routes/notifications";

const MAX_SHOWN = 9;

export function NotificationBell({ className }: { className?: string }) {
    const t = useT();
    const locale = useLocale();
    const unread = usePage().props.unreadNotifications ?? 0;
    const shown = unread > MAX_SHOWN ? `${MAX_SHOWN}+` : String(unread);
    const count = locale === "bn" ? toBanglaDigits(shown) : shown;
    const exact =
        locale === "bn" ? toBanglaDigits(String(unread)) : String(unread);

    return (
        <Link
            href={index()}
            aria-label={
                unread > 0
                    ? t("notifications.bell_unread", { count: exact })
                    : t("notifications.bell")
            }
            className={cn(
                "relative inline-flex min-h-11 min-w-11 items-center justify-center rounded-md text-foreground hover:bg-accent hover:text-accent-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none",
                className,
            )}
        >
            <Bell className="size-5" aria-hidden="true" />
            {unread > 0 && (
                <span
                    aria-hidden="true"
                    data-testid="notification-count"
                    className="absolute top-1 right-1 inline-flex min-w-5 items-center justify-center rounded-full bg-destructive px-1 text-xs leading-5 font-semibold text-destructive-foreground"
                >
                    {count}
                </span>
            )}
        </Link>
    );
}
