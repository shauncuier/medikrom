<?php

namespace App\Http\Controllers\Doctors;

use App\Domain\Doctors\Actions\SubmitVerification;
use App\Domain\Doctors\Actions\UploadVerificationDocument;
use App\Domain\Doctors\Actions\WithdrawVerification;
use App\Domain\Doctors\Models\DoctorProfile;
use App\Domain\Doctors\Models\VerificationRequest;
use App\Domain\Doctors\Verification\VerificationDocument;
use App\Domain\Doctors\Verification\VerificationRequestStatus;
use App\Domain\Doctors\VerificationStatus;
use App\Domain\Files\FilePurpose;
use App\Domain\Files\Files;
use App\Domain\Workspaces\ActionRefused;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Settings → Verification (F4): document slots, submit and withdraw. The doctor only. */
class VerificationController extends Controller
{
    use ResolvesOwnDoctorProfile;

    public function show(Request $request): Response
    {
        $profile = $this->ownDoctorProfile($request);
        $current = self::currentRequest($profile);
        $files = $current?->documentFiles() ?? collect();
        $status = $profile->verification_status;

        return Inertia::render('settings/verification', [
            'status' => $status->value,
            'bmdcNumber' => $status === VerificationStatus::Verified ? $profile->bmdc_number : null,
            'note' => $status === VerificationStatus::NeedsChanges ? self::reviewNote($profile) : null,
            'submittedAt' => $current?->submitted_at?->toIso8601String(),
            'editable' => $status->allowsDocumentChanges(),
            'slots' => array_map(function (VerificationDocument $slot) use ($current, $files) {
                $file = $files->get((string) $current?->documentId($slot));

                return [
                    'slot' => $slot->value,
                    'required' => $slot->isRequired(),
                    'file' => $file === null ? null : [
                        'url' => Files::temporaryUrl($file, 30),
                        'isImage' => str_starts_with($file->mime, 'image/'),
                    ],
                ];
            }, VerificationDocument::cases()),
            'maxKilobytes' => FilePurpose::DoctorVerification->maxKilobytes(),
        ]);
    }

    public function upload(Request $request, string $slot, UploadVerificationDocument $upload): RedirectResponse
    {
        $document = VerificationDocument::tryFrom($slot) ?? abort(404);
        $request->validate([Files::FIELD => ['required', 'file']]);

        try {
            $upload($this->ownDoctorProfile($request), $this->signedInUser($request), $document, $request->file(Files::FIELD));
        } catch (ActionRefused $refused) {
            throw ValidationException::withMessages([Files::FIELD => $refused->translated()]);
        }

        return back();
    }

    public function submit(Request $request, SubmitVerification $submit): RedirectResponse
    {
        try {
            $submit($this->ownDoctorProfile($request), $this->signedInUser($request));
        } catch (ActionRefused $refused) {
            throw ValidationException::withMessages(['verification' => $refused->translated()]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('app.verification.submitted')]);

        return back();
    }

    public function withdraw(Request $request, WithdrawVerification $withdraw): RedirectResponse
    {
        try {
            $withdraw($this->ownDoctorProfile($request), $this->signedInUser($request));
        } catch (ActionRefused $refused) {
            throw ValidationException::withMessages(['verification' => $refused->translated()]);
        }

        return back();
    }

    /** The draft or submitted request if there is one, else the last reviewed one (its documents stay visible). */
    private static function currentRequest(DoctorProfile $profile): ?VerificationRequest
    {
        return $profile->verificationRequests()->open()->first() ?? $profile->latestVerificationRequest;
    }

    private static function reviewNote(DoctorProfile $profile): ?string
    {
        return $profile->verificationRequests()
            ->where('status', VerificationRequestStatus::NeedsChanges)
            ->latest('reviewed_at')
            ->value('note');
    }
}
