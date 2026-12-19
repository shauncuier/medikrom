<?php

namespace App\Http\Controllers\Chambers;

use App\Domain\Chambers\Weekday;
use App\Domain\Doctors\Actions\ManageLeave;
use App\Domain\Doctors\Models\DoctorLeave;
use App\Domain\Tenancy\Permission;
use App\Domain\Tenancy\TenantContext;
use App\Domain\Workspaces\ActionRefused;
use App\Http\Controllers\Controller;
use App\Support\Time;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Settings → Leave: the practice doctor's leave (read with chamber:read, change with schedule:manage). */
class LeaveController extends Controller
{
    use ResolvesPracticeChambers;

    public const MAX_DAYS = 90;

    /** Past leave stays visible this many days. */
    private const PAST_DAYS = 30;

    public function index(): Response
    {
        $today = Time::local(now())->toDateString();

        $leaves = DoctorLeave::query()
            ->where('doctor_profile_id', $this->currentPractice()->id)
            ->whereDate('ends_on', '>=', Time::local(now())->subDays(self::PAST_DAYS)->toDateString())
            ->orderBy('starts_on')
            ->get();

        return Inertia::render('settings/leave', [
            'leaves' => $leaves->map(fn (DoctorLeave $leave) => [
                'id' => $leave->id,
                'from' => Weekday::date($leave->starts_on),
                'to' => Weekday::date($leave->ends_on),
                'reason' => $leave->reason,
                'notifyPatients' => $leave->notify_patients,
                'state' => match (true) {
                    $leave->ends_on->toDateString() < $today => 'past',
                    $leave->starts_on->toDateString() <= $today => 'current',
                    default => 'upcoming',
                },
            ])->all(),
            'today' => $today,
            'maxDays' => self::MAX_DAYS,
            'canManage' => app(TenantContext::class)->can(Permission::ScheduleManage),
        ]);
    }

    public function store(Request $request, ManageLeave $leave): RedirectResponse
    {
        $doctor = $this->currentPractice();
        $today = Time::local(now())->toDateString();

        $request->merge(['reason' => $request->filled('reason') ? $request->string('reason')->squish()->value() : null]);
        $validated = $request->validate([
            'starts_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$today],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on', function (string $attribute, mixed $value, \Closure $fail) use ($request) {
                $start = $request->date('starts_on', 'Y-m-d');
                $end = is_string($value) ? CarbonImmutable::createFromFormat('Y-m-d', $value) : null;

                if ($start !== null && $end instanceof CarbonImmutable && $start->diffInDays($end) + 1 > self::MAX_DAYS) {
                    $fail('app.leave.too_long')->translate(['days' => self::MAX_DAYS]);
                }
            }],
            'reason' => ['nullable', 'string', 'max:120'],
            'notify_patients' => ['boolean'],
        ], attributes: [
            'starts_on' => __('app.leave.from'),
            'ends_on' => __('app.leave.to'),
            'reason' => __('app.leave.reason'),
        ]);

        try {
            $leave->add($doctor, $validated['starts_on'], $validated['ends_on'], $validated['reason'], $request->boolean('notify_patients'));
        } catch (ActionRefused $refusal) {
            $this->refusedAs('starts_on', $refusal);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('app.leave.added')]);

        return back();
    }

    public function destroy(string $leave, ManageLeave $manage): RedirectResponse
    {
        $model = DoctorLeave::query()
            ->where('doctor_profile_id', $this->currentPractice()->id)
            ->findOrFail($leave);

        try {
            $manage->remove($model);
        } catch (ActionRefused $refusal) {
            $this->refusedAs('leave', $refusal);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('app.leave.removed')]);

        return back();
    }
}
