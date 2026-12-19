<?php

namespace App\Http\Controllers\Chambers;

use App\Domain\Chambers\Actions\ManageSchedules;
use App\Domain\Workspaces\ActionRefused;
use App\Http\Controllers\Controller;
use App\Http\Requests\Chambers\ScheduleRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/** Weekly schedules on a chamber's page (schedule:manage). Overlap refusals name the clash under `schedule`. */
class ScheduleController extends Controller
{
    use ResolvesPracticeChambers;

    public function store(ScheduleRequest $request, string $chamber, ManageSchedules $schedules): RedirectResponse
    {
        try {
            $schedules->add($this->doctorChamber($chamber), $request->sittings());
        } catch (ActionRefused $refusal) {
            $this->refusedAs('schedule', $refusal);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('app.chambers.schedules.added')]);

        return back();
    }

    public function update(ScheduleRequest $request, string $schedule, ManageSchedules $schedules): RedirectResponse
    {
        try {
            $schedules->update($this->schedule($schedule), $request->sitting());
        } catch (ActionRefused $refusal) {
            $this->refusedAs('schedule', $refusal);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('app.chambers.schedules.saved')]);

        return back();
    }

    public function destroy(string $schedule, ManageSchedules $schedules): RedirectResponse
    {
        $schedules->delete($this->schedule($schedule));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('app.chambers.schedules.deleted')]);

        return back();
    }
}
