<?php

use App\Domain\Audit\AuditAction;
use App\Domain\Chambers\ChamberType;
use App\Domain\Chambers\Models\Chamber;
use App\Domain\Chambers\Models\ChamberSchedule;
use App\Domain\Chambers\Models\DoctorChamber;
use App\Domain\Doctors\PracticeRole;
use App\Domain\Organizations\OrganizationRole;
use App\Domain\Tenancy\Tenancy;
use App\Models\User;

/** @return array<string, mixed> */
function chamberForm(array $overrides = []): array
{
    return [
        'name' => 'Popular Diagnostic Centre',
        'type' => ChamberType::DiagnosticCentre->value,
        'address' => 'House 16, Road 2, Dhanmondi',
        'district' => 'dhaka',
        'area' => 'Dhanmondi',
        'serial_phone' => '01712 345678',
        'fee' => 800,
        'follow_up_fee' => 500,
        ...$overrides,
    ];
}

it('lets the practice owner add a chamber with fees and lands on its page', function () {
    $owner = User::factory()->withPhone()->create();
    $practice = ownPractice($owner);

    $response = $this->actingAs($owner)->post(route('chambers.store'), chamberForm());

    $doctorChamber = Tenancy::system(fn () => DoctorChamber::query()->with('chamber')->sole());
    $response->assertRedirect(route('chambers.show', $doctorChamber->chamber_id));

    expect($doctorChamber->doctor_profile_id)->toBe($practice->id)
        ->and($doctorChamber->practice_doctor_id)->toBe($practice->id)
        ->and($doctorChamber->fee)->toBe(800)
        ->and($doctorChamber->follow_up_fee)->toBe(500)
        ->and($doctorChamber->chamber->practice_doctor_id)->toBe($practice->id)
        ->and($doctorChamber->chamber->serial_phone)->toBe('+8801712345678')
        ->and($doctorChamber->chamber->type)->toBe(ChamberType::DiagnosticCentre);

    $audit = chamberAudits(AuditAction::ChamberCreated)[0];
    expect($audit->entity_id)->toBe($doctorChamber->chamber_id)
        ->and($audit->practice_doctor_id)->toBe($practice->id)
        ->and($audit->metadata)->toBe([]);
});

it('accepts landlines and Bangla digits for the serial phone and leaves it optional', function (string $typed, ?string $stored) {
    $owner = User::factory()->withPhone()->create();
    ownPractice($owner);

    $this->actingAs($owner)->post(route('chambers.store'), chamberForm(['serial_phone' => $typed]))->assertSessionHasNoErrors();

    expect(Tenancy::system(fn () => Chamber::query()->sole()->serial_phone))->toBe($stored);
})->with([
    'Dhaka landline' => ['02-9123456', '029123456'],
    'district landline' => ['0721 776655', '0721776655'],
    'Bangla digits' => ['০১৭১২৩৪৫৬৭৮', '+8801712345678'],
    'empty' => ['', null],
]);

it('validates the chamber form', function (array $overrides, string $field) {
    $owner = User::factory()->withPhone()->create();
    ownPractice($owner);

    $this->actingAs($owner)->post(route('chambers.store'), chamberForm($overrides))->assertSessionHasErrors($field);

    expect(Tenancy::system(fn () => Chamber::query()->count()))->toBe(0);
})->with([
    'no name' => [['name' => ''], 'name'],
    'link in name' => [['name' => 'Visit evil.click now'], 'name'],
    'unknown type' => [['type' => 'spa'], 'type'],
    'unknown district' => [['district' => 'atlantis'], 'district'],
    'no address' => [['address' => ''], 'address'],
    'bad phone' => [['serial_phone' => '12345'], 'serial_phone'],
    'negative fee' => [['fee' => -1], 'fee'],
    'huge fee' => [['fee' => 100_001], 'fee'],
    'fractional fee' => [['fee' => 800.5], 'fee'],
]);

it('edits a chamber and audits only the names of changed fields', function () {
    $owner = User::factory()->withPhone()->create();
    $practice = ownPractice($owner);
    $doctorChamber = practiceChamber($practice, ['name' => 'Old name', 'district' => 'dhaka']);

    $this->actingAs($owner)->patch(route('chambers.update', $doctorChamber->chamber_id), chamberForm([
        'name' => 'Labaid Specialized',
        'district' => 'dhaka',
        'fee' => 1000,
    ]))->assertSessionHasNoErrors();

    $doctorChamber->refresh();
    expect(Tenancy::system(fn () => $doctorChamber->chamber->name))->toBe('Labaid Specialized')
        ->and($doctorChamber->fee)->toBe(1000);

    $metadata = chamberAudits(AuditAction::ChamberUpdated)[0]->metadata;
    expect($metadata)->toHaveKeys(['name', 'fee'])
        ->and(array_unique(array_values($metadata)))->toBe([true])
        ->and(json_encode($metadata))->not->toContain('Labaid');
});

it('lists chambers with fees and weekly hours, archived last', function () {
    $owner = User::factory()->withPhone()->create();
    $practice = ownPractice($owner);
    $archived = practiceChamber($practice, ['name' => 'Aaa Old Clinic', 'archived_at' => now()]);
    $active = practiceChamber($practice, ['name' => 'Zed Diagnostic']);
    Tenancy::system(function () use ($active) {
        foreach ([6, 1, 3] as $weekday) {
            ChamberSchedule::factory()->for($active)->on($weekday, '17:00', '21:00')->create();
        }
    });

    $this->actingAs($owner)->get(route('chambers.index'))
        ->assertInertia(fn ($page) => $page->component('settings/chambers/index')
            ->where('canManage', true)
            ->where('chambers.0.id', $active->chamber_id)
            ->where('chambers.0.hours', ['Sat, Mon, Wed · 5:00 PM – 9:00 PM'])
            ->where('chambers.0.fee', 800)
            ->where('chambers.1.id', $archived->chamber_id)
            ->where('chambers.1.archived', true)
            ->has('districts', 64));
});

it('shows receptionists chambers read-only and refuses their changes', function () {
    $practice = ownPractice(User::factory()->withPhone()->create());
    $doctorChamber = practiceChamber($practice);
    $assistant = User::factory()->withPhone()->create();
    joinPracticeAs($practice, $assistant, PracticeRole::Receptionist);

    $this->actingAs($assistant)->get(route('chambers.index'))->assertInertia(fn ($page) => $page->where('canManage', false));
    $this->actingAs($assistant)->get(route('chambers.show', $doctorChamber->chamber_id))
        ->assertInertia(fn ($page) => $page->where('canManageChamber', false)->where('canManageSchedules', false));

    $this->actingAs($assistant)->post(route('chambers.store'), chamberForm())->assertForbidden();
    $this->actingAs($assistant)->patch(route('chambers.update', $doctorChamber->chamber_id), chamberForm())->assertForbidden();
    $this->actingAs($assistant)->post(route('chambers.archive', $doctorChamber->chamber_id))->assertForbidden();
});

it('hides another practice\'s chambers', function () {
    $owner = User::factory()->withPhone()->create();
    ownPractice($owner);
    $foreign = practiceChamber(ownPractice(User::factory()->withPhone()->create()));

    $this->actingAs($owner)->get(route('chambers.show', $foreign->chamber_id))->assertNotFound();
    $this->actingAs($owner)->patch(route('chambers.update', $foreign->chamber_id), chamberForm())->assertNotFound();
    $this->actingAs($owner)->post(route('chambers.archive', $foreign->chamber_id))->assertNotFound();
    $this->actingAs($owner)->get(route('chambers.index'))->assertInertia(fn ($page) => $page->has('chambers', 0));
});

it('is not offered in organization workspaces or to guests', function () {
    $user = User::factory()->create();
    joinOrganization($user, OrganizationRole::Owner);

    $this->actingAs($user)->get(route('chambers.index'))->assertNotFound();
    $this->actingAs($user)->post(route('chambers.store'), chamberForm())->assertNotFound();

    auth()->logout();
    $this->get(route('chambers.index'))->assertRedirect(route('login'));
});

it('archives a chamber and restores it', function () {
    $owner = User::factory()->withPhone()->create();
    $doctorChamber = practiceChamber(ownPractice($owner));

    $this->actingAs($owner)->post(route('chambers.archive', $doctorChamber->chamber_id))->assertSessionHasNoErrors();
    expect(Tenancy::system(fn () => $doctorChamber->chamber->fresh()->isArchived()))->toBeTrue();

    $this->actingAs($owner)->post(route('chambers.restore', $doctorChamber->chamber_id))->assertSessionHasNoErrors();
    expect(Tenancy::system(fn () => $doctorChamber->chamber->fresh()->isArchived()))->toBeFalse()
        ->and(chamberAudits(AuditAction::ChamberArchived))->toHaveCount(1)
        ->and(chamberAudits(AuditAction::ChamberRestored))->toHaveCount(1);
});

it('refuses to restore a chamber whose hours now clash, naming the clash', function () {
    $owner = User::factory()->withPhone()->create();
    $practice = ownPractice($owner);
    $old = practiceChamber($practice, ['archived_at' => now()]);
    $current = practiceChamber($practice, ['name' => 'Ibn Sina Dhanmondi']);
    Tenancy::system(function () use ($old, $current) {
        ChamberSchedule::factory()->for($old)->on(6, '17:00', '21:00')->create();
        ChamberSchedule::factory()->for($current)->on(6, '18:00', '20:00')->create();
    });

    $this->actingAs($owner)->post(route('chambers.restore', $old->chamber_id))
        ->assertSessionHasErrors(['chamber' => 'Clashes with Ibn Sina Dhanmondi, Saturday 6:00 PM – 8:00 PM.']);

    expect(Tenancy::system(fn () => $old->chamber->fresh()->isArchived()))->toBeTrue();
});
