import InputError from '@/components/input-error';
import { NativeSelect } from '@/components/native-select';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useT } from '@/lib/i18n';

export type Option = { value: string; label: string };

export type ChamberValues = {
    name: string;
    type: string;
    address: string;
    district: string;
    area: string | null;
    serial_phone: string | null;
    fee: number | null;
    follow_up_fee: number | null;
};

/** The chamber fields shared by "New chamber" and "Chamber details". Used inside a <Form>. */
export function ChamberFields({
    values,
    errors,
    types,
    districts,
    feeMax,
    idPrefix,
}: {
    values?: ChamberValues;
    errors: Record<string, string | undefined>;
    types: Option[];
    districts: Option[];
    feeMax: number;
    idPrefix: string;
}) {
    const t = useT();
    const id = (field: string) => `${idPrefix}-${field}`;

    return (
        <div className="grid gap-4 sm:grid-cols-2">
            <div className="grid gap-2 sm:col-span-2">
                <Label htmlFor={id('name')}>{t('chambers.fields.name')}</Label>
                <Input
                    id={id('name')}
                    name="name"
                    defaultValue={values?.name}
                    maxLength={120}
                    required
                    className="min-h-11"
                    aria-invalid={errors.name ? true : undefined}
                />
                <InputError message={errors.name} />
            </div>

            <div className="grid gap-2">
                <Label htmlFor={id('type')}>{t('chambers.fields.type')}</Label>
                <NativeSelect
                    id={id('type')}
                    name="type"
                    defaultValue={values?.type ?? ''}
                    required
                >
                    <option value="" disabled>
                        {t('chambers.type_placeholder')}
                    </option>
                    {types.map((type) => (
                        <option key={type.value} value={type.value}>
                            {type.label}
                        </option>
                    ))}
                </NativeSelect>
                <InputError message={errors.type} />
            </div>

            <div className="grid gap-2">
                <Label htmlFor={id('district')}>
                    {t('chambers.fields.district')}
                </Label>
                <NativeSelect
                    id={id('district')}
                    name="district"
                    defaultValue={values?.district ?? ''}
                    required
                >
                    <option value="" disabled>
                        {t('chambers.district_placeholder')}
                    </option>
                    {districts.map((district) => (
                        <option key={district.value} value={district.value}>
                            {district.label}
                        </option>
                    ))}
                </NativeSelect>
                <InputError message={errors.district} />
            </div>

            <div className="grid gap-2 sm:col-span-2">
                <Label htmlFor={id('address')}>
                    {t('chambers.fields.address')}
                </Label>
                <Input
                    id={id('address')}
                    name="address"
                    defaultValue={values?.address}
                    maxLength={255}
                    required
                    autoComplete="street-address"
                    className="min-h-11"
                />
                <InputError message={errors.address} />
            </div>

            <div className="grid gap-2">
                <Label htmlFor={id('area')}>{t('chambers.fields.area')}</Label>
                <Input
                    id={id('area')}
                    name="area"
                    defaultValue={values?.area ?? ''}
                    maxLength={80}
                    className="min-h-11"
                />
                <InputError message={errors.area} />
            </div>

            <div className="grid gap-2">
                <Label htmlFor={id('serial_phone')}>
                    {t('chambers.fields.serial_phone')}
                </Label>
                <Input
                    id={id('serial_phone')}
                    name="serial_phone"
                    type="tel"
                    inputMode="tel"
                    defaultValue={values?.serial_phone ?? ''}
                    maxLength={30}
                    placeholder="01XXXXXXXXX"
                    className="min-h-11"
                />
                <InputError message={errors.serial_phone} />
            </div>

            <div className="grid gap-2">
                <Label htmlFor={id('fee')}>{t('chambers.fields.fee')}</Label>
                <Input
                    id={id('fee')}
                    name="fee"
                    type="number"
                    inputMode="numeric"
                    min={0}
                    max={feeMax}
                    step={1}
                    defaultValue={values?.fee ?? ''}
                    required
                    className="min-h-11"
                />
                <InputError message={errors.fee} />
            </div>

            <div className="grid gap-2">
                <Label htmlFor={id('follow_up_fee')}>
                    {t('chambers.fields.follow_up_fee')}
                </Label>
                <Input
                    id={id('follow_up_fee')}
                    name="follow_up_fee"
                    type="number"
                    inputMode="numeric"
                    min={0}
                    max={feeMax}
                    step={1}
                    defaultValue={values?.follow_up_fee ?? ''}
                    className="min-h-11"
                />
                <InputError message={errors.follow_up_fee} />
            </div>
        </div>
    );
}
