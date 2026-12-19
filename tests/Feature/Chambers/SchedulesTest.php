<?php

use App\Domain\Audit\AuditAction;
use App\Domain\Chambers\Actions\ManageSchedules;
use App\Domain\Chambers\Models\ChamberSchedule;
use App\Domain\Doctors\PracticeRole;
use App\Domain\Tenancy\Tenancy;
use App\Domain\Tenancy\Workspace;
use App\Domain\Tenancy\WorkspaceType;
use App\Domain\Workspaces\ActionRefused;
use App\Models\User;

/** @return array<string, mixed> */
function scheduleForm(array $overrides = []): array
{
    return [
        'weekdays' => [6, 1, 3],
        'start_time' => '17:00',
        'end_time' => '21:00',
        'capacity' => 40,
        'online_serials' => 10,
        ...$overrides,
    ];
}

/** @return list<ChamberSchedule> */
function allSchedules(): array
{
    return Tenancy::system(fn () => ChamberSchedule::query()->orderBy('weekday')->get()->all());
}

it('adds one schedule per chosen day', function () {
    $owner = User::factory()->withPhone()->create();
    $practice = ownPractice($owner);
    $doctorChamber = practiceChamber($practice);

    $this->actingAs($owner)->post(route('chambers.schedules.store', $doctorChamber->chamber_id), scheduleForm())
        ->assertSessionHasNoErrors();

    $schedules = allSchedules();
    expect(array_map(fn ($s) => $s->weekday, $schedules))->toBe([1, 3, 6])
        ->and($schedules[0]->start_time)->toBe('17:00')
        ->and($schedules[0]->capacity)->toBe(40)
        ->and($schedules[0]->online_serials)->toBe(10)
        ->and($schedules[0]->practice_doctor_id)->toBe($practice->id)
        ->and(chamberAudits(AuditAction::ScheduleCreated)[0]->metadata)->toBe(['schedules' => 3]);
});

it('shows the schedules on the chamber page, Saturday first', function () {
    $owner = User::factory()->withPhone()->create();
    $doctorChamber = practiceChamber(ownPractice($owner));
    $this->actingAs($owner)->post(route('chambers.schedules.store', $doctorChamber->chamber_id), scheduleForm(['weekdays' => [0, 6]]));

    $this->actingAs($owner)->get(route('chambers.show', $doctorChamber->chamber_id))
        ->assertInertia(fn ($page) => $page->component('settings/chambers/show')
            ->where('schedules.0.weekday', 6)
            ->where('schedules.0.label', 'Saturday 5:00 PM – 9:00 PM, up to 40 serials')
            ->where('schedules.1.weekday', 0)
            ->where('canManageSchedules', true));
});

it('validates schedule times, days and capacity', function (array $overrides, string $field) {
    $owner = User::factory()->withPhone()->create();
    $doctorChamber = practiceChamber(ownPractice($owner));

    $this->actingAs($owner)->post(route('chambers.schedules.store', $doctorChamber->chamber_id), scheduleForm($overrides))
        ->assertSessionHasErrors($field);

    expect(allSchedules())->toBe([]);
})->with([
    'no days' => [['weekdays' => []], 'weekdays'],
    'day 7' => [['weekdays' => [7]], 'weekdays.0'],
    'repeated day' => [['weekdays' => [1, 1]], 'weekdays.0'],
    'not a time' => [['start_time' => '5pm'], 'start_time'],
    'not a quarter hour' => [['start_time' => '17:10'], 'start_time'],
    'ends before it starts' => [['start_time' => '21:00', 'end_time' => '17:00'], 'end_time'],
    'shorter than 30 minutes' => [['start_time' => '17:00', 'end_time' => '17:15'], 'end_time'],
    'no serials' => [['capacity' => 0], 'capacity'],
    'too many serials' => [['capacity' => 301], 'capacity'],
    'online above capacity' => [['capacity' => 20, 'online_serials' => 21], 'online_serials'],
    'slot mode' => [['mode' => 'slot'], 'mode'],
]);

it('refuses a schedule that overlaps another chamber on the same day, naming the clash', function () {
    $owner = User::factory()->withPhone()->create();
    $practice = ownPractice($owner);
    $first = practiceChamber($practice, ['name' => 'Popular Diagnostic']);
    $second = practiceChamber($practice);
    Tenancy::system(fn () => ChamberSchedule::factory()->for($first)->on(6, '16:00', '18:00')->create());

    $this->actingAs($owner)->post(route('chambers.schedules.store', $second->chamber_id), scheduleForm(['weekdays' => [1, 6]]))
        ->assertSessionHasErrors(['schedule' => 'Clashes with Popular Diagnostic, Saturday 4:00 PM – 6:00 PM.']);

    // All or nothing: Monday was free but is not saved either.
    expect(allSchedules())->toHaveCount(1);
});

it('names the clash in Bangla for a Bangla reader', function () {
    $owner = User::factory()->withPhone()->create(['locale' => 'bn']);
    $practice = ownPractice($owner);
    $first = practiceChamber($practice, ['name' => 'পপুলার ডায়াগনস্টিক']);
    $second = practiceChamber($practice);
    Tenancy::system(fn () => ChamberSchedule::factory()->for($first)->on(6, '16:00', '18:00')->create());

    $this->actingAs($owner)->withSession(['locale' => 'bn'])
        ->post(route('chambers.schedules.store', $second->chamber_id), scheduleForm(['weekdays' => [6]]))
        ->assertSessionHasErrors(['schedule' => 'পপুলার ডায়াগনস্টিক-এর সাথে মিলে যাচ্ছে, শনিবার ৪:০০ PM – ৬:০০ PM।']);
});

it('allows sittings that only touch, other days and other doctors\' hours', function () {
    $owner = User::factory()->withPhone()->create();
    $practice = ownPractice($owner);
    $first = practiceChamber($practice);
    $second = practiceChamber($practice);
    $otherDoctor = practiceChamber(ownPractice(User::factory()->withPhone()->create()));
    Tenancy::system(function () use ($first, $otherDoctor) {
        ChamberSchedule::factory()->for($first)->on(6, '10:00', '17:00')->create();
        ChamberSchedule::factory()->for($otherDoctor)->on(1, '17:00', '21:00')->create();
    });

    $this->actingAs($owner)->post(route('chambers.schedules.store', $second->chamber_id), scheduleForm(['weekdays' => [6, 1]]))
        ->assertSessionHasNoErrors();

    expect(allSchedules())->toHaveCount(4);
});

it('frees an archived chamber\'s hours for other chambers', function () {
    $owner = User::factory()->withPhone()->create();
    $practice = ownPractice($owner);
    $archived = practiceChamber($practice, ['archived_at' => now()]);
    $second = practiceChamber($practice);
    Tenancy::system(fn () => ChamberSchedule::factory()->for($archived)->on(6, '17:00', '21:00')->create());

    $this->actingAs($owner)->post(route('chambers.schedules.store', $second->chamber_id), scheduleForm(['weekdays' => [6]]))
        ->assertSessionHasNoErrors();
});

it('refuses schedule changes on an archived chamber', function () {
    $owner = User::factory()->withPhone()->create();
    $archived = practiceChamber(ownPractice($owner), ['archived_at' => now()]);

    $this->actingAs($owner)->post(route('chambers.schedules.store', $archived->chamber_id), scheduleForm())
        ->assertSessionHasErrors(['schedule' => __('app.chambers.archived_locked')]);
});

it('edits a schedule without clashing with itself, and refuses an edit into a clash', function () {
    $owner = User::factory()->withPhone()->create();
    $practice = ownPractice($owner);
    $doctorChamber = practiceChamber($practice);
    [$saturday, $monday] = Tenancy::system(fn () => [
        ChamberSchedule::factory()->for($doctorChamber)->on(6, '17:00', '21:00')->create(),
        ChamberSchedule::factory()->for($doctorChamber)->on(1, '17:00', '21:00')->create(),
    ]);

    $this->actingAs($owner)->patch(route('schedules.update', $saturday->id), [
        'weekday' => 6, 'start_time' => '18:00', 'end_time' => '22:00', 'capacity' => 50, 'online_serials' => null,
    ])->assertSessionHasNoErrors();

    expect(Tenancy::system(fn () => $saturday->fresh()))
        ->start_time->toBe('18:00')->capacity->toBe(50)->online_serials->toBeNull();

    $this->actingAs($owner)->patch(route('schedules.update', $saturday->id), [
        'weekday' => 1, 'start_time' => '20:00', 'end_time' => '22:00', 'capacity' => 50,
    ])->assertSessionHasErrors('schedule');

    expect(Tenancy::system(fn () => $saturday->fresh()->weekday))->toBe(6)
        ->and(chamberAudits(AuditAction::ScheduleUpdated)[0]->metadata)->toBe(['weekday' => 6]);
});

it('deletes a schedule', function () {
    $owner = User::factory()->withPhone()->create();
    $doctorChamber = practiceChamber(ownPractice($owner));
    $schedule = Tenancy::system(fn () => ChamberSchedule::factory()->for($doctorChamber)->create());

    $this->actingAs($owner)->delete(route('schedules.destroy', $schedule->id))->assertSessionHasNoErrors();

    expect(allSchedules())->toBe([])
        ->and(chamberAudits(AuditAction::ScheduleDeleted)[0]->entity_id)->toBe($schedule->id);
});

it('keeps schedules to their practice and to schedule:manage', function () {
    $owner = User::factory()->withPhone()->create();
    $practice = ownPractice($owner);
    $doctorChamber = practiceChamber($practice);
    $foreign = practiceChamber(ownPractice(User::factory()->withPhone()->create()));
    $foreignSchedule = Tenancy::system(fn () => ChamberSchedule::factory()->for($foreign)->create());
    $assistant = User::factory()->withPhone()->create();
    joinPracticeAs($practice, $assistant, PracticeRole::Receptionist);

    $this->actingAs($owner)->post(route('chambers.schedules.store', $foreign->chamber_id), scheduleForm())->assertNotFound();
    $this->actingAs($owner)->patch(route('schedules.update', $foreignSchedule->id), scheduleForm(['weekday' => 1]))->assertNotFound();
    $this->actingAs($owner)->delete(route('schedules.destroy', $foreignSchedule->id))->assertNotFound();
    $this->actingAs($assistant)->post(route('chambers.schedules.store', $doctorChamber->chamber_id), scheduleForm())->assertForbidden();

    expect(allSchedules())->toHaveCount(1);
});

it('checks overlaps under the doctor lock, so the second of two clashing saves is refused', function () {
    $owner = User::factory()->withPhone()->create();
    $practice = ownPractice($owner);
    $first = practiceChamber($practice);
    $second = practiceChamber($practice);
    $data = ['weekdays' => [6], 'start_time' => '17:00', 'end_time' => '21:00', 'capacity' => 40, 'online_serials' => null];

    enterWorkspace(new Workspace(WorkspaceType::Practice, $practice->id));
    app(ManageSchedules::class)->add($first->fresh(), $data);

    expect(fn () => app(ManageSchedules::class)->add($second->fresh(), $data))
        ->toThrow(ActionRefused::class);
});
