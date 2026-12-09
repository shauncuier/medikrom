<?php

namespace App\Domain\Workspaces\Onboarding;

use App\Domain\Audit\Audit;
use App\Domain\Audit\AuditAction;
use App\Domain\Auth\Models\UserRole;
use App\Domain\Auth\PlatformRole;
use App\Domain\Doctors\Models\DoctorProfile;
use App\Domain\Doctors\Models\PracticeMember;
use App\Domain\Doctors\PracticeRole;
use App\Domain\Tenancy\Workspace;
use App\Domain\Tenancy\WorkspaceType;
use App\Domain\Workspaces\BmdcNumber;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * F1 step 5: "I am a doctor". Creates the minimal doctor profile, the practice workspace with the
 * doctor as PRACTICE_OWNER, and the DOCTOR platform role, all or nothing.
 */
final class CreatePractice
{
    /** Kept short so the invitation SMS, which names the practice, stays within its segments. */
    public const PRACTICE_NAME_MAX = 60;

    /**
     * @param  array{name_en: string, name_bn: ?string, bmdc_number: string, specialty: string}  $details
     *
     * @throws DuplicateBmdcNumber
     * @throws PracticeAlreadyExists
     */
    public function __invoke(User $user, array $details, string $locale): DoctorProfile
    {
        $bmdc = BmdcNumber::normalize($details['bmdc_number']);
        $key = BmdcNumber::key($bmdc);

        $this->refuseDuplicate($user, $key);

        try {
            return DB::transaction(function () use ($user, $details, $bmdc, $key, $locale) {
                $profile = DoctorProfile::create([
                    'user_id' => $user->id,
                    'display_name' => $details['name_en'],
                    'name_bn' => $details['name_bn'],
                    'bmdc_number' => $bmdc,
                    'bmdc_key' => $key,
                    'specialty' => $details['specialty'],
                    'practice_name' => self::defaultPracticeName($details['name_en'], $details['name_bn'], $locale),
                ]);

                PracticeMember::create([
                    'practice_doctor_id' => $profile->id,
                    'user_id' => $user->id,
                    'role' => PracticeRole::Owner,
                ]);

                UserRole::firstOrCreate(['user_id' => $user->id, 'role' => PlatformRole::Doctor]);

                Audit::record(
                    AuditAction::WorkspacePracticeCreated,
                    $profile,
                    ['role' => PracticeRole::Owner->value],
                    $user,
                    new Workspace(WorkspaceType::Practice, $profile->id),
                );

                return $profile;
            });
        } catch (UniqueConstraintViolationException $e) {
            // A double submit: the first request already created this user's practice.
            if (DoctorProfile::query()->where('user_id', $user->id)->exists()) {
                throw new PracticeAlreadyExists;
            }

            // Two sign-ups raced for the same number; the loser is refused like any duplicate.
            $this->refuseDuplicate($user, $key);

            throw $e;
        }
    }

    /** "Dr. Karim Uddin's practice" / "ডা. করিম উদ্দিন-এর চেম্বার", cut to the column length. */
    public static function defaultPracticeName(string $nameEn, ?string $nameBn, string $locale): string
    {
        $name = $locale === 'bn' && filled($nameBn) ? (string) $nameBn : $nameEn;

        return Str::limit(trans('app.onboarding.doctor.default_practice_name', ['name' => $name], $locale), self::PRACTICE_NAME_MAX, '');
    }

    /** @throws DuplicateBmdcNumber */
    private function refuseDuplicate(User $user, string $key): void
    {
        $existing = DoctorProfile::query()->where('bmdc_key', $key)->first();

        if ($existing === null) {
            return;
        }

        // The number itself never goes in the audit row: the existing profile id is enough for support.
        Audit::record(AuditAction::SecurityBmdcDuplicate, $existing, [], $user, null);

        throw new DuplicateBmdcNumber($existing);
    }
}
