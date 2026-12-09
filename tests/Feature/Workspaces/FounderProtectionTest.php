<?php

use App\Domain\Doctors\Models\PracticeMember;
use App\Domain\Doctors\PracticeRole;
use App\Models\User;

/** @return array{User, PracticeMember, User, PracticeMember} founder, founder membership, co-owner, co-owner membership */
function practiceWithCoOwner(): array
{
    $founder = User::factory()->withPhone()->create();
    $practice = ownPractice($founder);
    $coOwner = User::factory()->withPhone()->create();
    $coOwnership = joinPracticeAs($practice, $coOwner, PracticeRole::Owner);

    return [$founder, PracticeMember::query()->where('user_id', $founder->id)->sole(), $coOwner, $coOwnership];
}

it('does not let a co-owner demote the founding doctor', function () {
    [, $founderMembership, $coOwner] = practiceWithCoOwner();

    $this->actingAs($coOwner)->patch(route('members.update', $founderMembership->id), ['role' => 'RECEPTIONIST'])
        ->assertSessionHasErrors(['member' => 'The doctor who founded this practice always stays its owner.']);

    expect($founderMembership->fresh()->role)->toBe(PracticeRole::Owner);
});

it('does not let a co-owner remove the founding doctor', function () {
    [, $founderMembership, $coOwner] = practiceWithCoOwner();

    $this->actingAs($coOwner)->delete(route('members.destroy', $founderMembership->id))
        ->assertSessionHasErrors('member');

    expect($founderMembership->fresh())->not->toBeNull();
});

it('does not let the founding doctor leave or demote themselves, even with a co-owner', function () {
    [$founder, $founderMembership] = practiceWithCoOwner();

    $this->actingAs($founder)->post(route('workspace.leave'))->assertSessionHasErrors('member');
    $this->actingAs($founder)->patch(route('members.update', $founderMembership->id), ['role' => 'RECEPTIONIST'])
        ->assertSessionHasErrors('member');

    expect($founderMembership->fresh()->role)->toBe(PracticeRole::Owner);
});

it('still lets the founder manage a co-owner, and a co-owner leave', function () {
    [$founder, , $coOwner, $coOwnership] = practiceWithCoOwner();

    $this->actingAs($founder)->patch(route('members.update', $coOwnership->id), ['role' => 'RECEPTIONIST'])
        ->assertSessionHasNoErrors();
    expect($coOwnership->fresh()->role)->toBe(PracticeRole::Receptionist);

    $this->actingAs($coOwner)->post(route('workspace.leave'))->assertRedirect(route('dashboard'));
    expect($coOwnership->fresh())->toBeNull();
});

it('marks the founder on the staff page', function () {
    [$founder] = practiceWithCoOwner();

    $this->actingAs($founder)->get(route('staff.index'))
        ->assertInertia(fn ($page) => $page->where('members.0.isFounder', true)->where('members.1.isFounder', false));
});
