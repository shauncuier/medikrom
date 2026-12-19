<?php

namespace App\Http\Controllers\Doctors;

use App\Domain\Doctors\Actions\UpdateProfile;
use App\Domain\Doctors\Actions\UploadProfileImage;
use App\Domain\Doctors\Models\Specialization;
use App\Domain\Files\FileAsset;
use App\Domain\Files\FilePurpose;
use App\Domain\Files\Files;
use App\Domain\Workspaces\ActionRefused;
use App\Http\Controllers\Controller;
use App\Http\Requests\Doctors\UpdateDoctorProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Settings → Doctor profile: only the practice's own doctor sees and edits it. */
class ProfileController extends Controller
{
    use ResolvesOwnDoctorProfile;

    public function edit(Request $request): Response
    {
        $profile = $this->ownDoctorProfile($request)->load('specializations:id', 'photo', 'signature');
        $locale = app()->getLocale();

        return Inertia::render('settings/doctor-profile', [
            'profile' => [
                'name_en' => $profile->display_name,
                'name_bn' => $profile->name_bn,
                'bmdc_number' => $profile->bmdc_number,
                'specialty' => $profile->specialty,
                'specializations' => $profile->specializations->pluck('id')->values(),
                'qualifications' => implode("\n", $profile->qualifications ?? []),
                'bio_en' => $profile->bio_en,
                'bio_bn' => $profile->bio_bn,
                'languages' => $profile->languages ?? [],
                'photo_url' => self::imageUrl($profile->photo),
                'signature_url' => self::imageUrl($profile->signature),
            ],
            'bmdcLocked' => $profile->isVerified(),
            'specializationOptions' => Specialization::query()->orderBy('sort_order')->get()
                ->map(fn (Specialization $specialization) => ['id' => $specialization->id, 'name' => $specialization->name($locale)]),
            'languageOptions' => UpdateDoctorProfileRequest::LANGUAGES,
            'limits' => [
                'qualifications' => UpdateDoctorProfileRequest::QUALIFICATIONS_MAX,
                'bio' => UpdateDoctorProfileRequest::BIO_MAX_LENGTH,
                'photo_kb' => FilePurpose::DoctorPhoto->maxKilobytes(),
                'signature_kb' => FilePurpose::DoctorSignature->maxKilobytes(),
            ],
        ]);
    }

    public function update(UpdateDoctorProfileRequest $request, UpdateProfile $updateProfile): RedirectResponse
    {
        try {
            $updateProfile($this->ownDoctorProfile($request), $this->signedInUser($request), $request->profile());
        } catch (ActionRefused $refused) {
            throw ValidationException::withMessages(['bmdc_number' => $refused->translated()]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('app.doctor_profile.saved')]);

        return back();
    }

    public function updatePhoto(Request $request, UploadProfileImage $upload): RedirectResponse
    {
        return $this->storeImage($request, $upload, FilePurpose::DoctorPhoto);
    }

    public function updateSignature(Request $request, UploadProfileImage $upload): RedirectResponse
    {
        return $this->storeImage($request, $upload, FilePurpose::DoctorSignature);
    }

    private function storeImage(Request $request, UploadProfileImage $upload, FilePurpose $purpose): RedirectResponse
    {
        $request->validate([Files::FIELD => ['required', 'file']]);

        $upload($this->ownDoctorProfile($request), $this->signedInUser($request), $purpose, $request->file(Files::FIELD));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('app.doctor_profile.saved')]);

        return back();
    }

    private static function imageUrl(?FileAsset $file): ?string
    {
        return $file === null ? null : Files::temporaryUrl($file, 30);
    }
}
