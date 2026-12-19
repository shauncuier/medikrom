<?php

namespace App\Http\Controllers\Chambers;

use App\Domain\Chambers\Actions\ManageHolidays;
use App\Domain\Chambers\Models\ChamberHoliday;
use App\Domain\Workspaces\ActionRefused;
use App\Http\Controllers\Controller;
use App\Support\Time;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** Chamber holidays (chamber:manage): today or later, within a year, one per date. */
class HolidayController extends Controller
{
    use ResolvesPracticeChambers;

    public function store(Request $request, string $chamber, ManageHolidays $holidays): RedirectResponse
    {
        $doctorChamber = $this->doctorChamber($chamber);
        $today = Time::local(now());

        $request->merge(['reason' => $request->filled('reason') ? $request->string('reason')->squish()->value() : null]);
        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$today->toDateString(), 'before_or_equal:'.$today->addYear()->toDateString()],
            'reason' => ['nullable', 'string', 'max:120'],
        ], attributes: ['date' => __('app.chambers.holidays.date'), 'reason' => __('app.chambers.holidays.reason')]);

        try {
            $holidays->add($doctorChamber->chamber, $validated['date'], $validated['reason']);
        } catch (ActionRefused $refusal) {
            $this->refusedAs('date', $refusal);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('app.chambers.holidays.added')]);

        return back();
    }

    public function destroy(string $holiday, ManageHolidays $holidays): RedirectResponse
    {
        $model = ChamberHoliday::query()->findOrFail($holiday);
        $this->doctorChamber($model->chamber_id);

        try {
            $holidays->remove($model);
        } catch (ActionRefused $refusal) {
            $this->refusedAs('holiday', $refusal);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('app.chambers.holidays.removed')]);

        return back();
    }
}
