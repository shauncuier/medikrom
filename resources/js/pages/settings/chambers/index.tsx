import { Form, Head, Link } from '@inertiajs/react';
import { Building2, ChevronRight } from 'lucide-react';
import ChamberController from '@/actions/App/Http/Controllers/Chambers/ChamberController';
import { ChamberFields } from '@/components/chamber-form';
import type { Option } from '@/components/chamber-form';
import { EmptyState } from '@/components/empty-state';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useLocale, useT } from '@/lib/i18n';
import { formatNumber } from '@/lib/schedule';
import { index, show } from '@/routes/chambers';

type ChamberRow = {
    id: string;
    name: string;
    type: string;
    district: string;
    area: string | null;
    serialPhone: string | null;
    fee: number;
    hours: string[];
    archived: boolean;
};

type Props = {
    chambers: ChamberRow[];
    canManage: boolean;
    types: Option[];
    districts: Option[];
    feeMax: number;
};

export default function ChambersIndex({
    chambers,
    canManage,
    types,
    districts,
    feeMax,
}: Props) {
    const t = useT();
    const locale = useLocale();

    return (
        <>
            <Head title={t('chambers.title')} />

            <h1 className="sr-only">{t('chambers.title')}</h1>

            <div className="space-y-8">
                <section className="space-y-4">
                    <Heading
                        variant="small"
                        title={t('chambers.title')}
                        description={t('chambers.description')}
                    />

                    {chambers.length === 0 ? (
                        <EmptyState
                            icon={Building2}
                            title={t('chambers.empty_title')}
                            body={t('chambers.empty_body')}
                            className="rounded-lg border border-dashed"
                        />
                    ) : (
                        <ul className="space-y-3">
                            {chambers.map((chamber) => (
                                <li key={chamber.id}>
                                    <Link
                                        href={show(chamber.id)}
                                        className="flex items-start gap-3 rounded-lg border bg-card p-4 hover:bg-accent focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                                    >
                                        <div className="min-w-0 flex-1 space-y-1">
                                            <p className="flex flex-wrap items-center gap-2 font-medium">
                                                <span className="break-words">
                                                    {chamber.name}
                                                </span>
                                                {chamber.archived && (
                                                    <Badge variant="muted">
                                                        {t(
                                                            'chambers.archived_badge',
                                                        )}
                                                    </Badge>
                                                )}
                                            </p>
                                            <p className="text-sm text-muted-foreground">
                                                {[
                                                    chamber.type,
                                                    chamber.area,
                                                    chamber.district,
                                                ]
                                                    .filter(Boolean)
                                                    .join(' · ')}
                                            </p>
                                            {chamber.hours.length > 0 ? (
                                                chamber.hours.map((line) => (
                                                    <p
                                                        key={line}
                                                        className="text-sm"
                                                    >
                                                        {line}
                                                    </p>
                                                ))
                                            ) : (
                                                <p className="text-sm text-muted-foreground">
                                                    {t('chambers.no_hours')}
                                                </p>
                                            )}
                                            <p className="text-sm">
                                                {t('chambers.fee', {
                                                    fee: formatNumber(
                                                        chamber.fee,
                                                        locale,
                                                    ),
                                                })}
                                                {chamber.serialPhone &&
                                                    ` · ${chamber.serialPhone}`}
                                            </p>
                                        </div>
                                        <ChevronRight
                                            className="mt-1 size-5 shrink-0 text-muted-foreground"
                                            aria-hidden="true"
                                        />
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}

                    {!canManage && (
                        <p className="text-sm text-muted-foreground">
                            {t('chambers.read_only')}
                        </p>
                    )}
                </section>

                {canManage && (
                    <section
                        aria-labelledby="new-chamber"
                        className="space-y-4 border-t pt-6"
                    >
                        <h2 id="new-chamber" className="text-base font-medium">
                            {t('chambers.add_heading')}
                        </h2>
                        <Form
                            {...ChamberController.store.form()}
                            className="space-y-4"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <ChamberFields
                                        errors={errors}
                                        types={types}
                                        districts={districts}
                                        feeMax={feeMax}
                                        idPrefix="new-chamber"
                                    />
                                    <Button
                                        type="submit"
                                        className="min-h-11"
                                        disabled={processing}
                                    >
                                        {t('chambers.add')}
                                    </Button>
                                </>
                            )}
                        </Form>
                    </section>
                )}
            </div>
        </>
    );
}

ChambersIndex.layout = {
    breadcrumbs: [{ title: 'chambers.title', href: index() }],
};
