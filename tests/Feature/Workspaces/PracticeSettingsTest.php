<?php

use App\Domain\Audit\AuditAction;
use App\Domain\Audit\AuditLog;
use App\Domain\Doctors\PracticeRole;
use App\Domain\Organizations\OrganizationRole;
use App\Domain\Tenancy\Tenancy;
use App\Models\User;

it('lets the owner rename the practice', function () {
    $owner = User::factory()->withPhone()->create();
    $practice = ownPractice($owner, "Dr. Karim's practice");

    $this->actingAs($owner)->get(route('practice.edit'))
        ->assertInertia(fn ($page) => $page->component('settings/practice')->where('practiceName', "Dr. Karim's practice")->where('canEdit', true));

    $this->actingAs($owner)->patch(route('practice.update'), ['practice_name' => '  Gulshan Chamber  '])
        ->assertSessionHas('status', 'practice-updated');

    expect($practice->fresh()->practice_name)->toBe('Gulshan Chamber')
        ->and($owner->workspaces()->sole()->name)->toBe('Gulshan Chamber');
});

it('validates the practice name', function (string $name) {
    $owner = User::factory()->withPhone()->create();
    ownPractice($owner, 'Old');

    $this->actingAs($owner)->patch(route('practice.update'), ['practice_name' => $name])->assertSessionHasErrors('practice_name');
})->with(['empty' => [''], 'too long' => [str_repeat('a', 61)]]);

it('shows receptionists the page read-only and refuses their rename', function () {
    $practice = ownPractice(User::factory()->withPhone()->create(), 'Old');
    $assistant = User::factory()->withPhone()->create();
    joinPracticeAs($practice, $assistant, PracticeRole::Receptionist);

    $this->actingAs($assistant)->get(route('practice.edit'))
        ->assertInertia(fn ($page) => $page->where('canEdit', false)->where('practiceName', 'Old'));
    $this->actingAs($assistant)->patch(route('practice.update'), ['practice_name' => 'New'])->assertForbidden();

    expect($practice->fresh()->practice_name)->toBe('Old');
});

it('is not offered for organization workspaces', function () {
    $user = User::factory()->create();
    joinOrganization($user, OrganizationRole::Owner);

    $this->actingAs($user)->get(route('practice.edit'))->assertNotFound();
});

it('audits a rename with ids only', function () {
    $owner = User::factory()->withPhone()->create();
    $practice = ownPractice($owner, 'Old name');

    $this->actingAs($owner)->patch(route('practice.update'), ['practice_name' => 'New name']);

    $audit = Tenancy::system(fn () => AuditLog::query()
        ->where('action', AuditAction::WorkspacePracticeRenamed)->sole());

    expect($audit->entity_id)->toBe($practice->id)
        ->and($audit->practice_doctor_id)->toBe($practice->id)
        ->and(json_encode($audit->metadata))->not->toContain('name');
});
