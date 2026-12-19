import { router } from '@inertiajs/react';
import {
    Camera,
    CircleCheck,
    FileText,
    RotateCcw,
    Upload,
    WifiOff,
} from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { compressImage } from '@/lib/compress-image';
import { useT } from '@/lib/i18n';

type UploadState =
    | { kind: 'idle' }
    | { kind: 'compressing' }
    | { kind: 'uploading'; percent: number }
    | { kind: 'waiting' }
    | { kind: 'failed'; message: string | null };

export type SlotFile = { url: string; isImage: boolean };

/**
 * DESIGN-SYSTEM §7.9: one verification document. Take a photo (rear camera) or choose a file;
 * large photos are shrunk first. Without a connection the upload waits for the browser to come
 * back online (best effort; the offline queue is the offline-desk module).
 */
export function DocumentUploadSlot({
    slot,
    required,
    file,
    editable,
    uploadUrl,
    maxMegabytes,
}: {
    slot: string;
    required: boolean;
    file: SlotFile | null;
    editable: boolean;
    uploadUrl: string;
    maxMegabytes: number;
}) {
    const t = useT();
    const cameraInput = useRef<HTMLInputElement>(null);
    const fileInput = useRef<HTMLInputElement>(null);
    const pending = useRef<File | null>(null);
    const [state, setState] = useState<UploadState>({ kind: 'idle' });
    const title = t(`verification.slots.${slot}.title`);
    const headingId = `slot-${slot}`;

    const send = (upload: File) => {
        pending.current = upload;

        if (!navigator.onLine) {
            setState({ kind: 'waiting' });

            return;
        }

        router.post(
            uploadUrl,
            { file: upload },
            {
                forceFormData: true,
                preserveScroll: true,
                onStart: () => setState({ kind: 'uploading', percent: 0 }),
                onProgress: (progress) =>
                    setState({
                        kind: 'uploading',
                        percent: Math.round(progress?.percentage ?? 0),
                    }),
                onSuccess: () => {
                    pending.current = null;
                    setState({ kind: 'idle' });
                },
                onError: (errors) =>
                    setState({ kind: 'failed', message: errors.file ?? null }),
                onNetworkError: () => {
                    setState(
                        navigator.onLine
                            ? { kind: 'failed', message: null }
                            : { kind: 'waiting' },
                    );

                    return false;
                },
            },
        );
    };

    useEffect(() => {
        if (state.kind !== 'waiting') {
            return;
        }

        const retry = () => pending.current && send(pending.current);
        window.addEventListener('online', retry, { once: true });

        return () => window.removeEventListener('online', retry);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [state.kind]);

    const choose = async (event: React.ChangeEvent<HTMLInputElement>) => {
        const picked = event.target.files?.[0];
        event.target.value = '';

        if (!picked) {
            return;
        }

        setState({ kind: 'compressing' });
        send(await compressImage(picked));
    };

    const busy = state.kind === 'compressing' || state.kind === 'uploading';

    return (
        <section
            aria-labelledby={headingId}
            className="space-y-3 rounded-lg border bg-card p-4"
        >
            <div className="flex flex-wrap items-start justify-between gap-2">
                <div className="space-y-1">
                    <h3 id={headingId} className="font-medium">
                        {title}
                    </h3>
                    <p className="text-sm text-muted-foreground">
                        {t(`verification.slots.${slot}.why`)}
                    </p>
                </div>
                <Badge variant={required ? 'default' : 'muted'}>
                    {t(
                        required
                            ? 'verification.required'
                            : 'verification.optional',
                    )}
                </Badge>
            </div>

            {file && (
                <div className="flex items-center gap-3">
                    {file.isImage ? (
                        <img
                            src={file.url}
                            alt={t('verification.preview_alt', {
                                document: title,
                            })}
                            className="size-16 rounded-md border object-cover"
                        />
                    ) : (
                        <FileText
                            className="size-10 text-muted-foreground"
                            aria-hidden="true"
                        />
                    )}
                    <div className="space-y-1">
                        <p className="flex items-center gap-1 text-sm font-medium text-success">
                            <CircleCheck
                                className="size-4"
                                aria-hidden="true"
                            />
                            {t('verification.uploaded')}
                        </p>
                        <a
                            href={file.url}
                            target="_blank"
                            rel="noreferrer noopener"
                            className="text-sm underline underline-offset-4"
                        >
                            {t('verification.view')}
                        </a>
                    </div>
                </div>
            )}

            <div aria-live="polite" className="space-y-2">
                {state.kind === 'compressing' && (
                    <p className="text-sm text-muted-foreground">
                        {t('verification.compressing')}
                    </p>
                )}
                {state.kind === 'uploading' && (
                    <div className="space-y-1">
                        <p className="text-sm">
                            {t('verification.uploading', {
                                percent: state.percent,
                            })}
                        </p>
                        <progress
                            value={state.percent}
                            max={100}
                            aria-label={title}
                            className="h-2 w-full overflow-hidden rounded-full accent-primary"
                        />
                    </div>
                )}
                {state.kind === 'waiting' && (
                    <p className="flex items-center gap-1 text-sm text-warning-text">
                        <WifiOff className="size-4" aria-hidden="true" />
                        {t('verification.waiting_online')}
                    </p>
                )}
                {state.kind === 'failed' && (
                    <div className="space-y-2">
                        <InputError
                            message={state.message ?? t('verification.failed')}
                        />
                        {pending.current && state.message === null && (
                            <Button
                                type="button"
                                variant="outline"
                                className="min-h-11"
                                onClick={() =>
                                    pending.current && send(pending.current)
                                }
                            >
                                <RotateCcw aria-hidden="true" />
                                {t('verification.retry')}
                            </Button>
                        )}
                    </div>
                )}
            </div>

            {editable && (
                <>
                    <div className="flex flex-wrap gap-2">
                        <Button
                            type="button"
                            className="min-h-11"
                            disabled={busy}
                            onClick={() => cameraInput.current?.click()}
                            aria-describedby={headingId}
                        >
                            <Camera aria-hidden="true" />
                            {t('verification.take_photo')}
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            className="min-h-11"
                            disabled={busy}
                            onClick={() => fileInput.current?.click()}
                            aria-describedby={headingId}
                        >
                            <Upload aria-hidden="true" />
                            {t(
                                file
                                    ? 'verification.replace'
                                    : 'verification.choose_file',
                            )}
                        </Button>
                    </div>
                    <p className="text-xs text-muted-foreground">
                        {t('verification.hint', { size: maxMegabytes })}
                    </p>
                    <input
                        ref={cameraInput}
                        type="file"
                        accept="image/*"
                        capture="environment"
                        className="sr-only"
                        tabIndex={-1}
                        aria-hidden="true"
                        onChange={choose}
                        data-testid={`${slot}-camera`}
                    />
                    <input
                        ref={fileInput}
                        type="file"
                        accept="image/jpeg,image/png,application/pdf"
                        className="sr-only"
                        tabIndex={-1}
                        aria-hidden="true"
                        onChange={choose}
                        data-testid={`${slot}-file`}
                    />
                </>
            )}
        </section>
    );
}
