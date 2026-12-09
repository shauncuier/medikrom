<?php

use App\Domain\Audit\AuditAction;
use App\Domain\Audit\AuditLog;
use App\Domain\Doctors\Models\PracticeMember;
use App\Domain\Doctors\PracticeRole;
use App\Domain\Tenancy\Tenancy;
use App\Models\User;
use Illuminate\Support\Facades\Route;

function membershipOf(User $user): ?PracticeMember
{
    return PracticeMember::query()->where('user_id', $user->id)->first();
}

function roleChangeAudits(): int
{
    return Tenancy::system(fn () => AuditLog::query()->where('action', AuditAction::WorkspaceRoleChanged)->count());
}

it('lets the owner make a receptionist an owner and back, audited', function () {
    $owner = User::factory()->withPhone()->create();
    $practice = ownPractice($owner);
    $assistant = joinPracticeAs($practice, User::factory()->withPhone()->create(), PracticeRole::Receptionist);

    $this->actingAs($owner)->patch(route('members.update', $assistant->id), ['role' => 'PRACTICE_OWNER'])
        ->assertSessionHas('status', 'role-changed');
    expect($assistant->fresh()->role)->toBe(PracticeRole::Owner);

    $this->actingAs($owner)->patch(route('members.update', $assistant->id), ['role' => 'RECEPTIONIST']);
    expect($assistant->fresh()->role)->toBe(PracticeRole::Receptionist);

    $audit = Tenancy::system(fn () => AuditLog::query()->where('action', AuditAction::WorkspaceRoleChanged)->latest('id')->first());
    expect(roleChangeAudits())->toBe(2)
        ->and($audit->practice_doctor_id)->toBe($practice->id)
        ->and($audit->metadata)->toMatchArray(['member_id' => $assistant->id, 'from' => 'PRACTICE_OWNER', 'to' => 'RECEPTIONIST']);
});

it('never demotes the last owner', function () {
    $owner = User::factory()->withPhone()->create();
    joinPractice($owner, PracticeRole::Owner); // not the founder, so only the last-owner rule applies
    $membership = membershipOf($owner);

    $this->actingAs($owner)->patch(route('members.update', $membership->id), ['role' => 'RECEPTIONIST'])
        ->assertSessionHasErrors(['member' => 'A practice needs at least one owner. Make someone else an owner first.']);

    expect($membership->fresh()->role)->toBe(PracticeRole::Owner)
        ->and(roleChangeAudits())->toBe(0);
});

it('never removes the last owner', function () {
    $owner = User::factory()->withPhone()->create();
    joinPractice($owner, PracticeRole::Owner); // not the founder, so only the last-owner rule applies
    $membership = membershipOf($owner);

    $this->actingAs($owner)->delete(route('members.destroy', $membership->id))->assertSessionHasErrors('member');

    expect($membership->fresh())->not->toBeNull();
});

it('never lets the last owner leave', function () {
    $owner = User::factory()->withPhone()->create();
    joinPractice($owner, PracticeRole::Owner); // not the founder, so only the last-owner rule applies

    $this->actingAs($owner)->post(route('workspace.leave'))->assertSessionHasErrors('member');

    expect(membershipOf($owner))->not->toBeNull();
});

it('lets a second owner leave once another owner exists, but never removes the founder', function () {
    $owner = User::factory()->withPhone()->create();
    $practice = ownPractice($owner);
    $second = User::factory()->withPhone()->create();
    joinPracticeAs($practice, $second, PracticeRole::Owner);

    $this->actingAs($second)->delete(route('members.destroy', membershipOf($owner)->id))->assertSessionHasErrors('member');
    expect(membershipOf($owner))->not->toBeNull();

    $this->actingAs($second)->post(route('workspace.leave'))->assertRedirect(route('dashboard'));
    expect(membershipOf($second))->toBeNull();
});

it('removes a member, who loses access on the next request', function () {
    Route::middleware(['web', 'auth', 'tenant'])->get('/_workspace_probe', fn () => 'ok');

    $owner = User::factory()->withPhone()->create();
    $practice = ownPractice($owner);
    $assistant = User::factory()->withPhone()->create();
    $membership = joinPracticeAs($practice, $assistant, PracticeRole::Receptionist);

    $this->actingAs($assistant)->withHeader('X-Tenant', "practice:{$practice->id}")->get('/_workspace_probe')->assertOk();

    $this->actingAs($owner)->delete(route('members.destroy', $membership->id))->assertSessionHas('status', 'member-removed');

    $this->actingAs($assistant)->withHeader('X-Tenant', "practice:{$practice->id}")->get('/_workspace_probe')->assertNotFound();
    $this->actingAs($assistant)->withHeader('X-Tenant', "practice:{$practice->id}")->get(route('staff.index'))->assertNotFound();

    $audit = Tenancy::system(fn () => AuditLog::query()->where('action', AuditAction::WorkspaceMemberRemoved)->sole());
    expect($audit->metadata)->toMatchArray(['member_id' => $membership->id, 'user_id' => $assistant->id, 'reason' => 'removed']);
});

it('lets a receptionist leave', function () {
    $practice = ownPractice(User::factory()->withPhone()->create());
    $assistant = User::factory()->withPhone()->create();
    joinPracticeAs($practice, $assistant, PracticeRole::Receptionist);

    $this->actingAs($assistant)->post(route('workspace.leave'))->assertRedirect(route('dashboard'));

    expect(membershipOf($assistant))->toBeNull()
        ->and(Tenancy::system(fn () => AuditLog::query()->where('action', AuditAction::WorkspaceMemberRemoved)->sole()->metadata['reason']))->toBe('left');
});

it('does not let receptionists change roles or remove anyone', function () {
    $owner = User::factory()->withPhone()->create();
    $practice = ownPractice($owner);
    $assistant = User::factory()->withPhone()->create();
    joinPracticeAs($practice, $assistant, PracticeRole::Receptionist);

    $this->actingAs($assistant)->patch(route('members.update', membershipOf($owner)->id), ['role' => 'RECEPTIONIST'])->assertForbidden();
    $this->actingAs($assistant)->delete(route('members.destroy', membershipOf($owner)->id))->assertForbidden();

    expect(membershipOf($owner)->role)->toBe(PracticeRole::Owner);
});

it('returns 404 for members of another practice', function () {
    $owner = User::factory()->withPhone()->create();
    ownPractice($owner);
    $otherOwner = User::factory()->withPhone()->create();
    $other = ownPractice($otherOwner);
    $foreign = joinPracticeAs($other, User::factory()->withPhone()->create(), PracticeRole::Receptionist);

    $this->actingAs($owner)->patch(route('members.update', $foreign->id), ['role' => 'PRACTICE_OWNER'])->assertNotFound();
    $this->actingAs($owner)->delete(route('members.destroy', $foreign->id))->assertNotFound();
    $this->actingAs($owner)->withHeader('X-Tenant', "practice:{$other->id}")->get(route('staff.index'))->assertNotFound();

    expect($foreign->fresh())->not->toBeNull()->and($foreign->fresh()->role)->toBe(PracticeRole::Receptionist);
});

it('validates the new role', function () {
    $owner = User::factory()->withPhone()->create();
    $practice = ownPractice($owner);
    $assistant = joinPracticeAs($practice, User::factory()->withPhone()->create(), PracticeRole::Receptionist);

    $this->actingAs($owner)->patch(route('members.update', $assistant->id), ['role' => 'ORG_OWNER'])->assertSessionHasErrors('role');
});
