<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Doctors\Actions\ReviewVerification;
use App\Domain\Doctors\Models\VerificationRequest;
use App\Domain\Doctors\Verification\VerificationDocument;
use App\Domain\Doctors\Verification\VerificationRequestStatus;
use App\Domain\Files\FileAsset;
use App\Domain\Files\Files;
use App\Domain\Tenancy\Tenancy;
use App\Domain\Workspaces\ActionRefused;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Minimal verification queue for super admins (F14). Every read runs inside Tenancy::system(),
 * which is audited; documents are served only through short-lived signed links to document().
 * Moves to the admin console later.
 */
class VerificationReviewController extends Controller
{
    /** Minutes a document link stays valid. */
    private const LINK_MINUTES = 5;

    public function index(): Response
    {
        $pending = Tenancy::system(fn () => VerificationRequest::query()
            ->where('status', VerificationRequestStatus::Submitted)
            ->with('doctorProfile:id,display_name,name_bn,bmdc_number')
            ->oldest('submitted_at')
            ->get());

        return Inertia::render('admin/verifications/index', [
            'requests' => $pending->map(fn (VerificationRequest $request) => [
                'id' => $request->id,
                'doctor' => (string) $request->doctorProfile?->display_name,
                'doctorBn' => $request->doctorProfile?->name_bn,
                'bmdcNumber' => $request->doctorProfile?->bmdc_number,
                'submittedAt' => $request->submitted_at?->toIso8601String(),
            ])->values(),
        ]);
    }

    public function show(Request $request, string $verificationRequest): Response
    {
        $locale = app()->getLocale();

        return Tenancy::system(function () use ($request, $verificationRequest, $locale) {
            $review = VerificationRequest::query()->with('doctorProfile.specializations', 'reviewer:id,name')->findOrFail($verificationRequest);
            Gate::forUser($this->admin($request))->authorize('view', $review);
            $profile = $review->doctorProfile;
            $files = $review->documentFiles();

            return Inertia::render('admin/verifications/show', [
                'request' => [
                    'id' => $review->id,
                    'status' => $review->status->value,
                    'submittedAt' => $review->submitted_at?->toIso8601String(),
                    'reviewedAt' => $review->reviewed_at?->toIso8601String(),
                    'reviewer' => $review->reviewer?->name,
                    'note' => $review->note,
                    'canReview' => Gate::forUser($this->admin($request))->allows('review', $review)
                        && $review->status === VerificationRequestStatus::Submitted,
                ],
                'doctor' => [
                    'name_en' => (string) $profile?->display_name,
                    'name_bn' => $profile?->name_bn,
                    'bmdc_number' => $profile?->bmdc_number,
                    'specialty' => $profile?->specialty,
                    'specializations' => $profile?->specializations->map->name($locale)->values() ?? [],
                    'qualifications' => $profile->qualifications ?? [],
                ],
                'documents' => array_map(function (VerificationDocument $slot) use ($review, $files) {
                    $file = $files->get((string) $review->documentId($slot));

                    return [
                        'slot' => $slot->value,
                        'required' => $slot->isRequired(),
                        'file' => $file === null ? null : [
                            'url' => URL::temporarySignedRoute('admin.verifications.document', now()->addMinutes(self::LINK_MINUTES), [
                                'verificationRequest' => $review->id,
                                'slot' => $slot->value,
                            ]),
                            'isImage' => str_starts_with($file->mime, 'image/'),
                        ],
                    ];
                }, VerificationDocument::cases()),
                'noteMin' => ReviewVerification::NOTE_MIN,
                'noteMax' => ReviewVerification::NOTE_MAX,
            ]);
        });
    }

    public function document(Request $request, string $verificationRequest, string $slot): StreamedResponse
    {
        $document = VerificationDocument::tryFrom($slot) ?? abort(404);

        return Tenancy::system(function () use ($request, $verificationRequest, $document) {
            $review = VerificationRequest::query()->findOrFail($verificationRequest);
            Gate::forUser($this->admin($request))->authorize('view', $review);

            $file = FileAsset::query()->findOrFail($review->documentId($document) ?? abort(404));
            Gate::forUser($this->admin($request))->authorize('view', $file);

            return Files::response($file);
        });
    }

    public function approve(Request $request, string $verificationRequest, ReviewVerification $review): RedirectResponse
    {
        $this->decide($request, $verificationRequest, fn (VerificationRequest $pending, User $admin) => $review->approve($pending, $admin));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('app.admin.verifications.approved')]);

        return to_route('admin.verifications.index');
    }

    public function requestChanges(Request $request, string $verificationRequest, ReviewVerification $review): RedirectResponse
    {
        $request->merge(['note' => trim($request->string('note')->value())]);
        $validated = $request->validate(
            ['note' => ['required', 'string', 'min:'.ReviewVerification::NOTE_MIN, 'max:'.ReviewVerification::NOTE_MAX]],
            attributes: ['note' => __('app.admin.verifications.note')],
        );

        $this->decide($request, $verificationRequest, fn (VerificationRequest $pending, User $admin) => $review->requestChanges($pending, $admin, $validated['note']));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('app.admin.verifications.changes_requested')]);

        return to_route('admin.verifications.index');
    }

    /** @param  callable(VerificationRequest, User): void  $decision */
    private function decide(Request $request, string $verificationRequest, callable $decision): void
    {
        $admin = $this->admin($request);

        Tenancy::system(function () use ($verificationRequest, $admin, $decision) {
            $pending = VerificationRequest::query()->with('doctorProfile')->findOrFail($verificationRequest);
            Gate::forUser($admin)->authorize('review', $pending);

            try {
                $decision($pending, $admin);
            } catch (ActionRefused $refused) {
                throw ValidationException::withMessages(['review' => $refused->translated()]);
            }
        });
    }

    private function admin(Request $request): User
    {
        $user = $request->user();

        return $user instanceof User ? $user : abort(401);
    }
}
