<?php

use App\Domain\Audit\AuditAction;
use App\Domain\Chambers\ChamberCalendar;
use App\Domain\Chambers\ClosureReason;
use App\Domain\Chambers\Models\ChamberHoliday;
use App\Domain\Chambers\Models\ChamberSchedule;
use App\Domain\Doctors\Models\DoctorLeave;
use App\Domain\Doctors\PracticeRole;
use App\Domain\Tenancy\Tenancy;
use App\Domain\Tenancy\Workspace;
use App\Domain\Tenancy\WorkspaceType;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;

beforeEach(function () {
    // Saturday 27 Dec 2026, 10:00 in Dhaka.
    Carbon::setTestNow(CarbonImmutable::parse('2026-12-27 10:00', 'Asia/Dhaka'));
});

afterEach(fn () => Carbon::setTestNow());

it('adds a holiday and shows it on the chamber page', function () {
    $owner = User::factory()->withPhone()->create();
    $doctorChamber = practiceChamber(ownPractice($owner));

    $this->actingAs($owner)->post(route('chambers.holidays.store', $doctorChamber->chamber_id), ['date' => '2027-03-26', 'reason' => 'Independence Day'])
        ->assertSessionHasNoErrors();

    $this->actingAs($owner)->get(route('chambers.show', $doctorChamber->chamber_id))
        ->assertInertia(fn ($page) => $page->where('holidays.0.date', '2027-03-26')
            ->where('holidays.0.label', 'Fri, 26 Mar 2027')
            ->where('holidays.0.past', false));

    $audit = chamberAudits(AuditAction::ChamberHolidayAdded)[0];
    expect($audit->metadata)->toBe(['chamber_id' => $doctorChamber->chamber_id])
        ->and(json_encode($audit->metadata))->not->toContain('Independence');
});

it('validates holiday dates', function (string $date) {
    $owner = User::factory()->withPhone()->create();
    $doctorChamber = practiceChamber(ownPractice($owner));

    $this->actingAs($owner)->post(route('chambers.holidays.store', $doctorChamber->chamber_id), ['date' => $date])
        ->assertSessionHasErrors('date');
})->with(['yesterday' => ['2026-12-26'], 'over a year away' => ['2027-12-28'], 'not a date' => ['26/03/2027']]);

it('refuses the same holiday twice', function () {
    $owner = User::factory()->withPhone()->create();
    $doctorChamber = practiceChamber(ownPractice($owner));
    $this->actingAs($owner)->post(route('chambers.holidays.store', $doctorChamber->chamber_id), ['date' => '2026-12-27']);

    $this->actingAs($owner)->post(route('chambers.holidays.store', $doctorChamber->chamber_id), ['date' => '2026-12-27'])
        ->assertSessionHasErrors(['date' => __('app.chambers.holidays.duplicate')]);
});

it('removes upcoming holidays but not past ones', function () {
    $owner = User::factory()->withPhone()->create();
    $doctorChamber = practiceChamber(ownPractice($owner));
    [$upcoming, $past] = Tenancy::system(fn () => [
        ChamberHoliday::factory()->for($doctorChamber->chamber)->create(['date' => '2027-01-05']),
        ChamberHoliday::factory()->for($doctorChamber->chamber)->create(['date' => '2026-12-20']),
    ]);

    $this->actingAs($owner)->delete(route('holidays.destroy', $upcoming->id))->assertSessionHasNoErrors();
    $this->actingAs($owner)->delete(route('holidays.destroy', $past->id))->assertSessionHasErrors('holiday');

    expect(Tenancy::system(fn () => ChamberHoliday::query()->pluck('id')->all()))->toBe([$past->id]);
});

it('keeps holidays to their practice and to chamber:manage', function () {
    $owner = User::factory()->withPhone()->create();
    $practice = ownPractice($owner);
    $foreign = practiceChamber(ownPractice(User::factory()->withPhone()->create()));
    $foreignHoliday = Tenancy::system(fn () => ChamberHoliday::factory()->for($foreign->chamber)->create());
    $assistant = User::factory()->withPhone()->create();
    joinPracticeAs($practice, $assistant, PracticeRole::Receptionist);
    $own = practiceChamber($practice);

    $this->actingAs($owner)->post(route('chambers.holidays.store', $foreign->chamber_id), ['date' => '2027-01-05'])->assertNotFound();
    $this->actingAs($owner)->delete(route('holidays.destroy', $foreignHoliday->id))->assertNotFound();
    $this->actingAs($assistant)->post(route('chambers.holidays.store', $own->chamber_id), ['date' => '2027-01-05'])->assertForbidden();
});

it('adds leave and lists it with its state', function () {
    $owner = User::factory()->withPhone()->create();
    $practice = ownPractice($owner);

    $this->actingAs($owner)->post(route('leave.store'), [
        'starts_on' => '2027-01-10', 'ends_on' => '2027-01-14', 'reason' => 'Family wedding', 'notify_patients' => true,
    ])->assertSessionHasNoErrors();

    $leave = Tenancy::system(fn () => DoctorLeave::query()->sole());
    expect($leave->doctor_profile_id)->toBe($practice->id)
        ->and($leave->practice_doctor_id)->toBe($practice->id)
        ->and($leave->notify_patients)->toBeTrue()
        ->and(chamberAudits(AuditAction::DoctorLeaveAdded)[0]->metadata)->toBe(['days' => 5]);

    $this->actingAs($owner)->get(route('leave.index'))
        ->assertInertia(fn ($page) => $page->component('settings/leave')
            ->where('leaves.0.state', 'upcoming')
            ->where('leaves.0.from', 'Sun, 10 Jan 2027')
            ->where('canManage', true));
});

it('validates leave', function (array $data, string $field) {
    $owner = User::factory()->withPhone()->create();
    ownPractice($owner);

    $this->actingAs($owner)->post(route('leave.store'), $data)->assertSessionHasErrors($field);
})->with([
    'starts yesterday' => [['starts_on' => '2026-12-26', 'ends_on' => '2026-12-30'], 'starts_on'],
    'ends before it starts' => [['starts_on' => '2027-01-10', 'ends_on' => '2027-01-09'], 'ends_on'],
    'longer than 90 days' => [['starts_on' => '2027-01-01', 'ends_on' => '2027-04-01'], 'ends_on'],
]);

it('allows exactly 90 days of leave', function () {
    $owner = User::factory()->withPhone()->create();
    ownPractice($owner);

    $this->actingAs($owner)->post(route('leave.store'), ['starts_on' => '2027-01-01', 'ends_on' => '2027-03-31'])
        ->assertSessionHasNoErrors();
});

it('refuses overlapping leave', function () {
    $owner = User::factory()->withPhone()->create();
    $practice = ownPractice($owner);
    Tenancy::system(fn () => DoctorLeave::factory()->forPractice($practice)->between('2027-01-10', '2027-01-14')->create());

    $this->actingAs($owner)->post(route('leave.store'), ['starts_on' => '2027-01-14', 'ends_on' => '2027-01-20'])
        ->assertSessionHasErrors(['starts_on' => __('app.leave.overlap')]);
});

it('deletes upcoming leave, shortens current leave and keeps past leave', function () {
    $owner = User::factory()->withPhone()->create();
    $practice = ownPractice($owner);
    [$upcoming, $current, $past] = Tenancy::system(fn () => [
        DoctorLeave::factory()->forPractice($practice)->between('2027-01-10', '2027-01-14')->create(),
        DoctorLeave::factory()->forPractice($practice)->between('2026-12-25', '2026-12-30')->create(),
        DoctorLeave::factory()->forPractice($practice)->between('2026-12-01', '2026-12-05')->create(),
    ]);

    $this->actingAs($owner)->delete(route('leave.destroy', $upcoming->id))->assertSessionHasNoErrors();
    $this->actingAs($owner)->delete(route('leave.destroy', $current->id))->assertSessionHasNoErrors();
    $this->actingAs($owner)->delete(route('leave.destroy', $past->id))->assertSessionHasErrors('leave');

    expect(Tenancy::system(fn () => DoctorLeave::query()->find($upcoming->id)))->toBeNull()
        ->and(Tenancy::system(fn () => $current->fresh()->ends_on->toDateString()))->toBe('2026-12-26')
        ->and(Tenancy::system(fn () => $past->fresh()))->not->toBeNull();
});

it('keeps leave to its practice and to schedule:manage', function () {
    $owner = User::factory()->withPhone()->create();
    $practice = ownPractice($owner);
    $foreignLeave = Tenancy::system(fn () => DoctorLeave::factory()->forPractice(ownPractice(User::factory()->withPhone()->create()))->create());
    $assistant = User::factory()->withPhone()->create();
    joinPracticeAs($practice, $assistant, PracticeRole::Receptionist);

    $this->actingAs($owner)->delete(route('leave.destroy', $foreignLeave->id))->assertNotFound();
    $this->actingAs($assistant)->get(route('leave.index'))->assertInertia(fn ($page) => $page->where('canManage', false));
    $this->actingAs($assistant)->post(route('leave.store'), ['starts_on' => '2027-01-10', 'ends_on' => '2027-01-12'])->assertForbidden();
});

it('tells later modules when a chamber is closed and which schedules run', function () {
    $practice = ownPractice(User::factory()->withPhone()->create());
    $doctorChamber = practiceChamber($practice);
    Tenancy::system(function () use ($practice, $doctorChamber) {
        ChamberSchedule::factory()->for($doctorChamber)->on(6, '17:00', '21:00')->create();
        ChamberHoliday::factory()->for($doctorChamber->chamber)->create(['date' => '2027-01-02']);
        DoctorLeave::factory()->forPractice($practice)->between('2027-01-09', '2027-01-10')->create();
    });
    enterWorkspace(new Workspace(WorkspaceType::Practice, $practice->id));
    $doctorChamber = $doctorChamber->fresh();

    $saturday = CarbonImmutable::parse('2027-01-16');
    expect(ChamberCalendar::closure($doctorChamber, $saturday))->toBeNull()
        ->and(ChamberCalendar::schedulesOn($doctorChamber, $saturday))->toHaveCount(1)
        ->and(ChamberCalendar::schedulesOn($doctorChamber, CarbonImmutable::parse('2027-01-17')))->toHaveCount(0)
        ->and(ChamberCalendar::closure($doctorChamber, CarbonImmutable::parse('2027-01-02')))->toBe(ClosureReason::Holiday)
        ->and(ChamberCalendar::schedulesOn($doctorChamber, CarbonImmutable::parse('2027-01-02')))->toHaveCount(0)
        ->and(ChamberCalendar::closure($doctorChamber, CarbonImmutable::parse('2027-01-09')))->toBe(ClosureReason::Leave);

    $doctorChamber->chamber->forceFill(['archived_at' => now()])->save();
    expect(ChamberCalendar::closure($doctorChamber->fresh(), $saturday))->toBe(ClosureReason::Archived);
});
