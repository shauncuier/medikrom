<?php

namespace App\Http\Controllers\Workspaces;

use App\Domain\Tenancy\Workspace;
use App\Domain\Tenancy\WorkspaceType;
use App\Domain\Workspaces\Onboarding\CreatePractice;
use App\Domain\Workspaces\Onboarding\DuplicateBmdcNumber;
use App\Domain\Workspaces\Onboarding\PracticeAlreadyExists;
use App\Http\Controllers\Controller;
use App\Http\Middleware\ResolveTenant;
use App\Http\Requests\Workspaces\CreatePracticeRequest;
use App\Http\Requests\Workspaces\DoctorDetailsRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * F1 step 4–5: a verified account with no workspace and no doctor profile chooses a path. The
 * doctor wizard has two steps; step one is kept in the session so a reload resumes at step two.
 */
class OnboardingController extends Controller
{
    private const DRAFT = 'onboarding.doctor';

    public function showDoctor(Request $request): Response|RedirectResponse
    {
        $user = $this->user($request);

        if (! self::canOnboard($user)) {
            return redirect()->route('dashboard');
        }

        /** @var array{name_en?: string, name_bn?: ?string}|null $draft */
        $draft = $request->session()->get(self::DRAFT);

        return Inertia::render('onboarding/doctor', [
            'step' => $draft === null ? 1 : 2,
            'draft' => [
                'name_en' => $draft['name_en'] ?? $user->name,
                'name_bn' => $draft['name_bn'] ?? null,
            ],
        ]);
    }

    public function storeDetails(DoctorDetailsRequest $request): RedirectResponse
    {
        if (! self::canOnboard($this->user($request))) {
            return redirect()->route('dashboard');
        }

        $request->session()->put(self::DRAFT, $request->details());

        return redirect()->route('onboarding.doctor.show');
    }

    public function storeDoctor(CreatePracticeRequest $request, CreatePractice $createPractice): RedirectResponse
    {
        $user = $this->user($request);

        if (! self::canOnboard($user)) {
            return redirect()->route('dashboard');
        }

        try {
            $profile = $createPractice($user, $request->practice(), app()->getLocale());
        } catch (DuplicateBmdcNumber) {
            throw ValidationException::withMessages(['bmdc_number' => __('app.onboarding.doctor.bmdc_duplicate')]);
        } catch (PracticeAlreadyExists) {
            return redirect()->route('dashboard');
        }

        $request->session()->forget(self::DRAFT);
        Cookie::queue(ResolveTenant::cookieFor(new Workspace(WorkspaceType::Practice, $profile->id)));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('app.dashboard.practice_created')]);

        return redirect()->route('dashboard')->with('status', 'practice-created');
    }

    public function assistant(): Response
    {
        return Inertia::render('onboarding/assistant');
    }

    /** SPEC-workspaces: onboarding is for a signed-in, verified account with no workspace yet. */
    public static function canOnboard(User $user): bool
    {
        return ! $user->doctorProfile()->exists() && $user->workspaces()->isEmpty();
    }

    private function user(Request $request): User
    {
        $user = $request->user();

        return $user instanceof User ? $user : abort(401);
    }
}
