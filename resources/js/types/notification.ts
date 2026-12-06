export type InboxNotification = {
    id: string;
    event: string;
    title: string;
    body: string;
    read: boolean;
    created_at: string | null;
    created_ago: string | null;
};
