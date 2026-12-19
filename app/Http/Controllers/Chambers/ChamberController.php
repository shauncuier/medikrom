<?php

namespace App\Http\Controllers\Chambers;

use App\Domain\Chambers\Actions\ArchiveChamber;
use App\Domain\Chambers\Actions\SaveChamber;
use App\Domain\Chambers\ChamberType;
use App\Domain\Chambers\District;
use App\Domain\Chambers\Models\ChamberHoliday;
use App\Domain\Chambers\Models\ChamberSchedule;
use App\Domain\Chambers\Models\DoctorChamber;
use App\Domain\Chambers\SerialPhone;
use App\Domain\Chambers\Weekday;
use App\Domain\Tenancy\Permission;
use App\Domain\Tenancy\TenantContext;
use App\Domain\Workspaces\ActionRefused;
use App\Http\Controllers\Controller;
use App\Http\Requests\Chambers\SaveChamberRequest;
use App\Http\Requests\Chambers\ScheduleRequest;
use App\Support\Time;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/** Settings → Chambers (F5): the list, one chamber's page with schedules and holidays, archive and restore. */
class ChamberController extends Controller
{
    use ResolvesPracticeChambers;

    /** Past holidays stay visible this many days. */
    private const PAST_HOLIDAY_DAYS = 30;

    public function index(): Response
    {
        $doctorChambers = DoctorChamber::query()
            ->with(['chamber', 'schedules'])
            ->where('doctor_profile_id', $this->currentPractice()->id)
            ->get()
            ->sortBy(fn (DoctorChamber $row) => [$row->chamber->isArchived(), mb_strtolower($row->chamber->name)])
            ->values();

        return Inertia::render('settings/chambers/index', [
            'chambers' => $doctorChambers->map(fn (DoctorChamber $row) => [
                'id' => $row->chamber_id,
                'name' => $row->chamber->name,
                'type' => $row->chamber->type->label(),
                'district' => District::name($row->chamber->district, app()->getLocale()),
                'area' => $row->chamber->area,
                'serialPhone' => $row->chamber->serial_phone === null ? null : SerialPhone::display($row->chamber->serial_phone),
                'fee' => $row->fee,
                'hours' => Weekday::summary($row->schedules),
                'archived' => $row->chamber->isArchived(),
            ])->all(),
            'canManage' => app(TenantContext::class)->can(Permission::ChamberManage),
            ...self::formOptions(),
        ]);
    }

    public function store(SaveChamberRequest $request, SaveChamber $save): RedirectResponse
    {
        $doctorChamber = $save->create($this->currentPractice(), $request->chamber());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('app.chambers.created')]);

        return to_route('chambers.show', $doctorChamber->chamber_id);
    }

    public function show(string $chamber): Response
    {
        $doctorChamber = $this->doctorChamber($chamber);
        $model = $doctorChamber->chamber;
        $context = app(TenantContext::class);
        $today = Time::local(now())->toDateString();

        $holidays = ChamberHoliday::query()
            ->where('chamber_id', $model->id)
            ->whereDate('date', '>=', Time::local(now())->subDays(self::PAST_HOLIDAY_DAYS)->toDateString())
            ->orderBy('date')
            ->get();

        return Inertia::render('settings/chambers/show', [
            'chamber' => [
                'id' => $model->id,
                'name' => $model->name,
                'type' => $model->type->value,
                'address' => $model->address,
                'district' => $model->district,
                'area' => $model->area,
                'serial_phone' => $model->serial_phone === null ? null : SerialPhone::display($model->serial_phone),
                'fee' => $doctorChamber->fee,
                'follow_up_fee' => $doctorChamber->follow_up_fee,
                'archived' => $model->isArchived(),
            ],
            'schedules' => $doctorChamber->schedules()->get()
                ->sortBy(fn (ChamberSchedule $schedule) => [array_search($schedule->weekday, Weekday::DISPLAY_ORDER, true), $schedule->start_time])
                ->values()
                ->map(fn (ChamberSchedule $schedule) => [
                    'id' => $schedule->id,
                    'weekday' => $schedule->weekday,
                    'start_time' => $schedule->start_time,
                    'end_time' => $schedule->end_time,
                    'capacity' => $schedule->capacity,
                    'online_serials' => $schedule->online_serials,
                    'label' => __('app.chambers.schedules.preview', [
                        'day' => Weekday::name($schedule->weekday),
                        'start' => Weekday::time($schedule->start_time),
                        'end' => Weekday::time($schedule->end_time),
                        'capacity' => Weekday::number($schedule->capacity),
                    ]),
                ])->all(),
            'holidays' => $holidays->map(fn (ChamberHoliday $holiday) => [
                'id' => $holiday->id,
                'date' => $holiday->date->toDateString(),
                'label' => Weekday::date($holiday->date),
                'reason' => $holiday->reason,
                'past' => $holiday->date->toDateString() < $today,
            ])->all(),
            'today' => $today,
            'lastHolidayDate' => Time::local(now())->addYear()->toDateString(),
            'canManageChamber' => $context->can(Permission::ChamberManage),
            'canManageSchedules' => $context->can(Permission::ScheduleManage),
            'capacityMax' => ScheduleRequest::CAPACITY_MAX,
            ...self::formOptions(),
        ]);
    }

    public function update(SaveChamberRequest $request, string $chamber, SaveChamber $save): RedirectResponse
    {
        $save->update($this->doctorChamber($chamber), $request->chamber());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('app.chambers.saved')]);

        return back();
    }

    public function archive(string $chamber, ArchiveChamber $archive): RedirectResponse
    {
        $archive->archive($this->doctorChamber($chamber));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('app.chambers.archived')]);

        return back();
    }

    public function restore(string $chamber, ArchiveChamber $archive): RedirectResponse
    {
        try {
            $archive->restore($this->doctorChamber($chamber));
        } catch (ActionRefused $refusal) {
            $this->refusedAs('chamber', $refusal);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('app.chambers.restored')]);

        return back();
    }

    /** @return array{types: list<array{value: string, label: string}>, districts: list<array{value: string, label: string}>, feeMax: int} */
    private static function formOptions(): array
    {
        return [
            'types' => array_map(fn (ChamberType $type) => ['value' => $type->value, 'label' => $type->label()], ChamberType::cases()),
            'districts' => District::options(app()->getLocale()),
            'feeMax' => SaveChamberRequest::FEE_MAX,
        ];
    }
}
