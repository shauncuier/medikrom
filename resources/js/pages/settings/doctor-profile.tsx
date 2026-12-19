import { Form, Head } from '@inertiajs/react';
import { ImageOff } from 'lucide-react';
import ProfileController from '@/actions/App/Http/Controllers/Doctors/ProfileController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useT } from '@/lib/i18n';
import { edit } from '@/routes/doctor-profile';

type Profile = {
    name_en: string;
    name_bn: string | null;
    bmdc_number: string | null;
    specialty: string | null;
    specializations: string[];
    qualifications: string;
    bio_en: string | null;
    bio_bn: string | null;
    languages: string[];
    photo_url: string | null;
    signature_url: string | null;
};

type Props = {
    profile: Profile;
    bmdcLocked: boolean;
    specializationOptions: { id: string; name: string }[];
    languageOptions: string[];
    limits: {
        qualifications: number;
        bio: number;
        photo_kb: number;
        signature_kb: number;
    };
};

const textareaClass =
    'border-input placeholder:text-muted-foreground flex min-h-24 w-full rounded-md border bg-transparent px-3 py-2 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-invalid:border-destructive';

export default function DoctorProfile({
    profile,
    bmdcLocked,
    specializationOptions,
    languageOptions,
    limits,
}: Props) {
    const t = useT();

    return (
        <>
            <Head title={t('doctor_profile.title')} />

            <h1 className="sr-only">{t('doctor_profile.title')}</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title={t('doctor_profile.heading')}
                    description={t('doctor_profile.description')}
                />

                <Form
                    {...ProfileController.update.form()}
                    options={{ preserveScroll: true }}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="name_en">
                                    {t('doctor_profile.name_en')}
                                </Label>
                                <Input
                                    id="name_en"
                                    name="name_en"
                                    defaultValue={profile.name_en}
                                    maxLength={100}
                                    required
                                    autoComplete="name"
                                    className="min-h-11"
                                />
                                <InputError message={errors.name_en} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="name_bn">
                                    {t('doctor_profile.name_bn')}
                                </Label>
                                <Input
                                    id="name_bn"
                                    name="name_bn"
                                    lang="bn"
                                    defaultValue={profile.name_bn ?? ''}
                                    maxLength={100}
                                    className="min-h-11"
                                />
                                <InputError message={errors.name_bn} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="bmdc_number">
                                    {t('doctor_profile.bmdc_number')}
                                </Label>
                                <Input
                                    id="bmdc_number"
                                    name="bmdc_number"
                                    defaultValue={profile.bmdc_number ?? ''}
                                    maxLength={40}
                                    required
                                    readOnly={bmdcLocked}
                                    aria-describedby="bmdc_help"
                                    className="min-h-11 read-only:bg-muted"
                                />
                                <p
                                    id="bmdc_help"
                                    className="text-sm text-muted-foreground"
                                >
                                    {t(
                                        bmdcLocked
                                            ? 'doctor_profile.bmdc_locked'
                                            : 'doctor_profile.bmdc_change_warning',
                                    )}
                                </p>
                                <InputError message={errors.bmdc_number} />
                            </div>

                            <fieldset className="grid gap-2">
                                <legend className="text-sm font-medium">
                                    {t('doctor_profile.specializations')}
                                </legend>
                                <p className="text-sm text-muted-foreground">
                                    {t('doctor_profile.specializations_help')}
                                </p>
                                <div className="grid gap-1 sm:grid-cols-2">
                                    {specializationOptions.map((option) => (
                                        <label
                                            key={option.id}
                                            htmlFor={`specialization-${option.id}`}
                                            className="flex min-h-11 items-center gap-3 text-sm"
                                        >
                                            <Checkbox
                                                id={`specialization-${option.id}`}
                                                name="specializations[]"
                                                value={option.id}
                                                defaultChecked={profile.specializations.includes(
                                                    option.id,
                                                )}
                                                className="size-5"
                                            />
                                            {option.name}
                                        </label>
                                    ))}
                                </div>
                                <InputError
                                    message={
                                        errors.specializations ??
                                        errors['specializations.0']
                                    }
                                />
                            </fieldset>

                            <div className="grid gap-2">
                                <Label htmlFor="specialty">
                                    {t('doctor_profile.other_specialty')}
                                </Label>
                                <Input
                                    id="specialty"
                                    name="specialty"
                                    defaultValue={profile.specialty ?? ''}
                                    maxLength={100}
                                    aria-describedby="specialty_help"
                                    className="min-h-11"
                                />
                                <p
                                    id="specialty_help"
                                    className="text-sm text-muted-foreground"
                                >
                                    {t('doctor_profile.other_specialty_help')}
                                </p>
                                <InputError message={errors.specialty} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="qualifications">
                                    {t('doctor_profile.qualifications')}
                                </Label>
                                <textarea
                                    id="qualifications"
                                    name="qualifications"
                                    defaultValue={profile.qualifications}
                                    rows={4}
                                    aria-describedby="qualifications_help"
                                    className={textareaClass}
                                />
                                <p
                                    id="qualifications_help"
                                    className="text-sm text-muted-foreground"
                                >
                                    {t('doctor_profile.qualifications_help', {
                                        max: limits.qualifications,
                                    })}
                                </p>
                                <InputError message={errors.qualifications} />
                            </div>

                            {(['bio_en', 'bio_bn'] as const).map((field) => (
                                <div key={field} className="grid gap-2">
                                    <Label htmlFor={field}>
                                        {t(`doctor_profile.${field}`)}
                                    </Label>
                                    <textarea
                                        id={field}
                                        name={field}
                                        lang={field === 'bio_bn' ? 'bn' : 'en'}
                                        defaultValue={profile[field] ?? ''}
                                        maxLength={limits.bio}
                                        rows={3}
                                        aria-describedby={`${field}_help`}
                                        className={textareaClass}
                                    />
                                    <p
                                        id={`${field}_help`}
                                        className="text-sm text-muted-foreground"
                                    >
                                        {t('doctor_profile.bio_help', {
                                            max: limits.bio,
                                        })}
                                    </p>
                                    <InputError message={errors[field]} />
                                </div>
                            ))}

                            <fieldset className="grid gap-2">
                                <legend className="text-sm font-medium">
                                    {t('doctor_profile.languages')}
                                </legend>
                                <div className="flex flex-wrap gap-x-6">
                                    {languageOptions.map((language) => (
                                        <label
                                            key={language}
                                            htmlFor={`language-${language}`}
                                            className="flex min-h-11 items-center gap-3 text-sm"
                                        >
                                            <Checkbox
                                                id={`language-${language}`}
                                                name="languages[]"
                                                value={language}
                                                defaultChecked={profile.languages.includes(
                                                    language,
                                                )}
                                                className="size-5"
                                            />
                                            {t(
                                                `doctor_profile.language_names.${language}`,
                                            )}
                                        </label>
                                    ))}
                                </div>
                                <InputError
                                    message={
                                        errors.languages ??
                                        errors['languages.0']
                                    }
                                />
                            </fieldset>

                            <Button
                                type="submit"
                                className="min-h-11"
                                disabled={processing}
                            >
                                {t('common.save')}
                            </Button>
                        </>
                    )}
                </Form>
            </div>

            <ProfileImage
                kind="photo"
                url={profile.photo_url}
                maxKilobytes={limits.photo_kb}
                accept="image/jpeg,image/png,image/webp"
            />
            <ProfileImage
                kind="signature"
                url={profile.signature_url}
                maxKilobytes={limits.signature_kb}
                accept="image/png,image/jpeg"
            />
        </>
    );
}

function ProfileImage({
    kind,
    url,
    maxKilobytes,
    accept,
}: {
    kind: 'photo' | 'signature';
    url: string | null;
    maxKilobytes: number;
    accept: string;
}) {
    const t = useT();
    const action =
        kind === 'photo'
            ? ProfileController.updatePhoto
            : ProfileController.updateSignature;
    const inputId = `${kind}_file`;

    return (
        <div className="space-y-4">
            <Heading
                variant="small"
                title={t(`doctor_profile.${kind}`)}
                description={t(`doctor_profile.${kind}_help`, {
                    size: maxKilobytes,
                })}
            />
            {url ? (
                <img
                    src={url}
                    alt={t(`doctor_profile.${kind}_alt`)}
                    className={
                        kind === 'photo'
                            ? 'size-24 rounded-full border object-cover'
                            : 'h-16 max-w-60 rounded-md border bg-white object-contain p-1'
                    }
                />
            ) : (
                <p className="flex items-center gap-2 text-sm text-muted-foreground">
                    <ImageOff className="size-4" aria-hidden="true" />
                    {t('doctor_profile.none')}
                </p>
            )}
            <Form
                {...action.form()}
                options={{ preserveScroll: true }}
                resetOnSuccess
                className="flex flex-wrap items-end gap-2"
            >
                {({ processing, errors, progress }) => (
                    <>
                        <div className="grid gap-2">
                            <Label htmlFor={inputId} className="sr-only">
                                {t(`doctor_profile.${kind}`)}
                            </Label>
                            <Input
                                id={inputId}
                                name="file"
                                type="file"
                                accept={accept}
                                required
                                className="min-h-11 py-2"
                            />
                            {progress && (
                                <progress
                                    value={progress.percentage}
                                    max={100}
                                    className="h-2 w-full accent-primary"
                                />
                            )}
                            <InputError message={errors.file} />
                        </div>
                        <Button
                            type="submit"
                            variant="outline"
                            className="min-h-11"
                            disabled={processing}
                        >
                            {t(
                                url
                                    ? 'doctor_profile.replace'
                                    : 'doctor_profile.upload',
                            )}
                        </Button>
                    </>
                )}
            </Form>
        </div>
    );
}

DoctorProfile.layout = {
    breadcrumbs: [
        {
            title: 'doctor_profile.title',
            href: edit(),
        },
    ],
};
