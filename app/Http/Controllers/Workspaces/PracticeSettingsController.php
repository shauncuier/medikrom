<?php

namespace App\Http\Controllers\Workspaces;

use App\Domain\Audit\Audit;
use App\Domain\Audit\AuditAction;
use App\Domain\Tenancy\Permission;
use App\Domain\Tenancy\TenantContext;
use App\Domain\Workspaces\Onboarding\CreatePractice;
use App\Domain\Workspaces\SafeName;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/** Settings → Practice: the name the practice is shown and texted under (tenant:update), and leaving it. */
class PracticeSettingsController extends Controller
{
    use ResolvesCurrentPractice;

    public function edit(Request $request): Response
    {
        return Inertia::render('settings/practice', [
            'practiceName' => $this->currentPractice()->workspaceName(),
            'maxLength' => CreatePractice::PRACTICE_NAME_MAX,
            'canEdit' => app(TenantContext::class)->can(Permission::TenantUpdate),
            'status' => $request->session()->get('status'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $practice = $this->currentPractice();

        $request->merge(['practice_name' => $request->string('practice_name')->squish()->value()]);
        $validated = $request->validate(
            ['practice_name' => ['required', 'string', 'max:'.CreatePractice::PRACTICE_NAME_MAX, SafeName::rule()]],
            attributes: ['practice_name' => __('app.practice.name')],
        );

        DB::transaction(function () use ($practice, $validated) {
            $practice->forceFill(['practice_name' => $validated['practice_name']])->save();

            if ($practice->wasChanged('practice_name')) {
                Audit::record(AuditAction::WorkspacePracticeRenamed, $practice);
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('app.practice.saved')]);

        return back()->with('status', 'practice-updated');
    }
}
