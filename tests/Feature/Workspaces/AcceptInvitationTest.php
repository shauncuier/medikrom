<?php

use App\Domain\Audit\AuditAction;
use App\Domain\Audit\AuditLog;
use App\Domain\Doctors\Models\DoctorProfile;
use App\Domain\Doctors\Models\PracticeMember;
use App\Domain\Doctors\PracticeRole;
use App\Domain\Tenancy\Tenancy;
use App\Domain\Workspaces\Invitations\Invitation;
use App\Domain\Workspaces\Invitations\InvitationChannel;
use App\Http\Middleware\ResolveTenant;
use App\Models\User;

/** @return array{Invitation, string} */
function pendingInvitation(DoctorProfile $practice, string $contact = '+8801812345678', array $attributes = []): array
{
    $token = Invitation::newToken();
    $invitation = Tenancy::system(fn () => Invitation::factory()->for($practice, 'practice')->recipient($contact)->create([
        'token_hash' => Invitation::hashToken($token),
        ...$attributes,
    ]));

    return [$invitation, $token];
}

function acceptingPractice(): DoctorProfile
{
    return ownPractice(User::factory()->withPhone()->create(), "Dr. Karim's practice");
}

it('shows a signed-out visitor the practice, the number hint and where to sign in or sign up', function () {
    [, $token] = pendingInvitation(acceptingPractice());

    $this->get(route('invitations.show', $token))
        ->assertOk()
        ->assertHeader('Referrer-Policy', 'no-referrer')
        ->assertInertia(fn ($page) => $page->component('invitations/accept')
            ->where('state', 'pending')
            ->where('invitation.workspace', "Dr. Karim's practice")
            ->where('invitation.recipient', '•••• 5678')
            ->where('invitation.role', 'RECEPTIONIST')
            ->where('signedIn', false));

    expect(session('url.intended'))->toBe(route('invitations.show', $token));
});

it('says nothing about unknown tokens', function (string $token) {
    $this->get('/invitations/'.$token)
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('invitations/accept')
            ->where('state', 'invalid')
            ->where('invitation', null));
})->with(['unknown' => [str_repeat('a', 40)], 'short' => ['abc']]);

it('lets the invited, verified phone account join as receptionist and lands in the practice', function () {
    $practice = acceptingPractice();
    [$invitation, $token] = pendingInvitation($practice);
    $user = User::factory()->withPhone()->create(['phone' => '+8801812345678']);

    $this->actingAs($user)->get(route('invitations.show', $token))
        ->assertInertia(fn ($page) => $page->where('state', 'pending')->where('signedIn', true)->where('matches', true));

    $this->actingAs($user)->post(route('invitations.accept', $token))
        ->assertRedirect(route('dashboard'))
        ->assertCookie(ResolveTenant::COOKIE, "practice:{$practice->id}");

    $membership = PracticeMember::query()->where('user_id', $user->id)->sole();
    $invitation = Tenancy::system(fn () => $invitation->fresh());

    expect($membership->practice_doctor_id)->toBe($practice->id)
        ->and($membership->role)->toBe(PracticeRole::Receptionist)
        ->and($invitation->accepted_at)->not->toBeNull()
        ->and($invitation->accepted_by)->toBe($user->id);

    $audit = Tenancy::system(fn () => AuditLog::query()->where('action', AuditAction::WorkspaceMemberJoined)->sole());
    expect($audit->practice_doctor_id)->toBe($practice->id)
        ->and($audit->actor_user_id)->toBe($user->id)
        ->and($audit->metadata)->toMatchArray(['invitation_id' => $invitation->id, 'role' => 'RECEPTIONIST'])
        ->and(json_encode($audit->metadata))->not->toContain('5678');

    $this->actingAs($user)->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page->where('workspace.id', "practice:{$practice->id}")->where('workspace.role', 'RECEPTIONIST'));
});

it('accepts an email invitation only for the verified matching email', function () {
    [, $token] = pendingInvitation(acceptingPractice(), 'assistant@example.com');

    $unverified = User::factory()->unverified()->create(['email' => 'assistant@example.com']);
    $this->actingAs($unverified)->post(route('invitations.accept', $token))->assertRedirect(route('verification.notice'));

    $user = User::factory()->create(['email' => 'Assistant@Example.com']);
    $this->actingAs($user)->post(route('invitations.accept', $token))->assertRedirect(route('dashboard'));

    expect($user->practiceMemberships()->count())->toBe(1);
});

it('works once only', function () {
    $practice = acceptingPractice();
    [, $token] = pendingInvitation($practice);
    $user = User::factory()->withPhone()->create(['phone' => '+8801812345678']);

    $this->actingAs($user)->post(route('invitations.accept', $token))->assertRedirect(route('dashboard'));

    $this->actingAs($user)->post(route('invitations.accept', $token))
        ->assertSessionHasErrors(['invitation' => 'This invitation has already been used. Ask the doctor to send a new one.']);

    $this->actingAs($user)->get(route('invitations.show', $token))->assertInertia(fn ($page) => $page->where('state', 'accepted'));

    expect(PracticeMember::query()->where('user_id', $user->id)->count())->toBe(1);
});

it('refuses expired and revoked invitations with a clear message', function (array $attributes, string $state, string $message) {
    [, $token] = pendingInvitation(acceptingPractice(), attributes: $attributes);
    $user = User::factory()->withPhone()->create(['phone' => '+8801812345678']);

    $this->actingAs($user)->get(route('invitations.show', $token))->assertInertia(fn ($page) => $page->where('state', $state));
    $this->actingAs($user)->post(route('invitations.accept', $token))->assertSessionHasErrors(['invitation' => $message]);

    expect($user->practiceMemberships()->count())->toBe(0);
})->with([
    'expired' => [['expires_at' => now()->subMinute()], 'expired', 'This invitation has expired. Ask the doctor to send a new one.'],
    'revoked' => [['revoked_at' => now()], 'revoked', 'This invitation was cancelled. Ask the doctor to send a new one.'],
]);

it('expires seven days after it was sent', function () {
    [, $token] = pendingInvitation(acceptingPractice(), attributes: ['expires_at' => now()->addDays(7)]);
    $user = User::factory()->withPhone()->create(['phone' => '+8801812345678']);

    $this->travel(7)->days();
    $this->travel(1)->minutes();

    $this->actingAs($user)->post(route('invitations.accept', $token))->assertSessionHasErrors('invitation');
    expect($user->practiceMemberships()->count())->toBe(0);
});

it('refuses a signed-in account whose verified number differs, and audits the mismatch without numbers', function () {
    $practice = acceptingPractice();
    [$invitation, $token] = pendingInvitation($practice);
    $other = User::factory()->withPhone()->create(['phone' => '+8801899999999']);

    $this->actingAs($other)->get(route('invitations.show', $token))
        ->assertInertia(fn ($page) => $page->where('state', 'pending')->where('matches', false));

    $this->actingAs($other)->post(route('invitations.accept', $token))
        ->assertSessionHasErrors(['invitation' => 'This invitation was sent to the mobile number ending in 5678. Sign in with that number, or ask the doctor to resend.']);

    expect($other->practiceMemberships()->count())->toBe(0)
        ->and(Tenancy::system(fn () => $invitation->fresh()->accepted_at))->toBeNull();

    $audit = Tenancy::system(fn () => AuditLog::query()->where('action', AuditAction::SecurityInvitationMismatch)->sole());
    expect($audit->metadata)->toBe(['invitation_id' => $invitation->id])
        ->and($audit->practice_doctor_id)->toBe($practice->id);
});

it('refuses an email account for a phone invitation even when the email matches nothing', function () {
    [, $token] = pendingInvitation(acceptingPractice());
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('invitations.accept', $token))->assertSessionHasErrors('invitation');
    expect($user->practiceMemberships()->count())->toBe(0);
});

it('sends an unverified phone account to the SMS code first and returns to the invitation afterwards', function () {
    [, $token] = pendingInvitation(acceptingPractice());
    $user = User::factory()->unverifiedPhone()->create(['phone' => '+8801812345678']);

    $this->actingAs($user)->get(route('invitations.show', $token))->assertRedirect(route('phone.verify.show'));
    expect(session('url.intended'))->toBe(route('invitations.show', $token));

    $this->actingAs($user)->post(route('invitations.accept', $token))->assertRedirect(route('phone.verify.show'));
    expect($user->practiceMemberships()->count())->toBe(0);
});

it('never lets an unproven phone account accept, even with the matching number', function () {
    [, $token] = pendingInvitation(acceptingPractice());
    $user = User::factory()->unverifiedPhone()->create(['phone' => '+8801812345678', 'email' => 'x@example.com', 'email_verified_at' => now()]);

    expect($user->isVerified())->toBeFalse();

    $this->actingAs($user)->post(route('invitations.accept', $token))->assertRedirect(route('phone.verify.show'));
    expect($user->practiceMemberships()->count())->toBe(0);
});

it('marks the invitation used when the invitee is already a member, without a second membership', function () {
    $practice = acceptingPractice();
    [, $token] = pendingInvitation($practice);
    $user = User::factory()->withPhone()->create(['phone' => '+8801812345678']);
    joinPracticeAs($practice, $user, PracticeRole::Receptionist);

    $this->actingAs($user)->post(route('invitations.accept', $token))->assertRedirect(route('dashboard'));

    expect(PracticeMember::query()->where('user_id', $user->id)->count())->toBe(1);
});

it('ignores a token for one practice when the visitor is signed into another', function () {
    $practiceA = acceptingPractice();
    $practiceB = acceptingPractice();
    [, $token] = pendingInvitation($practiceA);
    $user = User::factory()->withPhone()->create(['phone' => '+8801812345678']);
    joinPracticeAs($practiceB, $user, PracticeRole::Receptionist);

    $this->actingAs($user)->withHeader(ResolveTenant::HEADER, "practice:{$practiceB->id}")
        ->post(route('invitations.accept', $token))
        ->assertRedirect(route('dashboard'))
        ->assertCookie(ResolveTenant::COOKIE, "practice:{$practiceA->id}");

    expect(PracticeMember::query()->where('user_id', $user->id)->pluck('practice_doctor_id')->sort()->values()->all())
        ->toBe(collect([$practiceA->id, $practiceB->id])->sort()->values()->all());
});

it('does not shield an unverified account holding the invited number from the stale purge', function () {
    pendingInvitation(acceptingPractice());
    $squatter = User::factory()->unverifiedPhone()->create(['phone' => '+8801812345678', 'created_at' => now()->subDays(2)]);

    expect(User::query()->staleUnverifiedPhone()->pluck('id')->all())->toBe([$squatter->id]);
});

it('throttles token guessing', function () {
    for ($i = 0; $i < 30; $i++) {
        $this->get('/invitations/'.str_repeat('b', 40));
    }

    $this->get('/invitations/'.str_repeat('b', 40))->assertTooManyRequests();
});

it('shows the invitation page in Bangla', function () {
    [, $token] = pendingInvitation(acceptingPractice());

    $this->withCookie('df_locale', 'bn')->get(route('invitations.show', $token))
        ->assertInertia(fn ($page) => $page->where('locale', 'bn')
            ->where('translations.invitations.title', 'আমন্ত্রণ'));
});

it('stores invitations for the right channel', function () {
    [$phone] = pendingInvitation(acceptingPractice());
    [$email] = pendingInvitation(acceptingPractice(), 'a@example.com');

    expect($phone->channel)->toBe(InvitationChannel::Phone)
        ->and($email->channel)->toBe(InvitationChannel::Email);
});

it('reveals neither the practice nor the number hint once an invitation is no longer pending', function (array $attributes) {
    [, $token] = pendingInvitation(acceptingPractice(), attributes: $attributes);

    $this->get(route('invitations.show', $token))
        ->assertInertia(fn ($page) => $page->where('invitation', null)->where('token', null));
})->with([
    'expired' => [['expires_at' => now()->subMinute()]],
    'revoked' => [['revoked_at' => now()]],
    'accepted' => [['accepted_at' => now()]],
]);
