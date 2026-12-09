<?php

use App\Domain\Audit\AuditAction;
use App\Domain\Audit\AuditLog;
use App\Domain\Doctors\Models\DoctorProfile;
use App\Domain\Doctors\PracticeRole;
use App\Domain\Notifications\Notifications\InvitationSent;
use App\Domain\Notifications\Sms\FakeSmsGateway;
use App\Domain\Organizations\OrganizationRole;
use App\Domain\Tenancy\Tenancy;
use App\Domain\Workspaces\Invitations\Invitation;
use App\Domain\Workspaces\Invitations\InviteMember;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;

const INVITEE_PHONE = '+8801812345678';

function invitationOwner(?string $practiceName = 'Dr. Karim\'s practice'): array
{
    $owner = User::factory()->withPhone()->create(['name' => 'Karim Uddin']);
    $practice = ownPractice($owner, $practiceName);

    return [$owner, $practice];
}

/** @return list<Invitation> */
function allInvitations(): array
{
    return Tenancy::system(fn () => Invitation::query()->orderBy('created_at')->get()->all());
}

function tokenFromSms(FakeSmsGateway $fake, int $index = -1): string
{
    $sent = $fake->sent();
    $body = $sent[$index < 0 ? count($sent) + $index : $index]->body;
    preg_match('#/invitations/([A-Za-z0-9]{40})#', $body, $matches);

    return $matches[1] ?? throw new RuntimeException('No invitation link in the SMS.');
}

it('lists members and pending invitations on the staff page with masked contacts', function () {
    [$owner, $practice] = invitationOwner();
    $assistant = User::factory()->withPhone()->create(['phone' => '+8801711112222', 'name' => 'Rahim']);
    joinPracticeAs($practice, $assistant, PracticeRole::Receptionist);

    $this->actingAs($owner)->post(route('invitations.store'), ['contact' => '01812345678', 'role' => 'RECEPTIONIST']);

    $this->actingAs($owner)->get(route('staff.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('settings/staff')
            ->has('members', 2)
            ->where('members.1.name', 'Rahim')
            ->where('members.1.contact', '•••• 2222')
            ->where('members.1.role', 'RECEPTIONIST')
            ->has('invitations', 1)
            ->where('invitations.0.recipient', '•••• 5678')
            ->missing('invitations.0.token_hash')
            ->where('roles', ['PRACTICE_OWNER', 'RECEPTIONIST']));
});

it('invites by phone: stores only hashes, texts a link without clinical text, and audits without the number', function () {
    $fake = FakeSmsGateway::install();
    [$owner, $practice] = invitationOwner();

    $this->actingAs($owner)->post(route('invitations.store'), ['contact' => '01812-345678', 'role' => 'RECEPTIONIST'])
        ->assertRedirect()
        ->assertSessionHas('status', 'invitation-sent');

    $invitation = allInvitations()[0];
    $token = tokenFromSms($fake);

    expect($invitation->practice_doctor_id)->toBe($practice->id)
        ->and($invitation->role)->toBe('RECEPTIONIST')
        ->and($invitation->recipient_hint)->toBe('5678')
        ->and($invitation->recipient_hash)->not->toContain('345678')
        ->and($invitation->token_hash)->toBe(hash('sha256', $token))
        ->and($invitation->invited_by)->toBe($owner->id)
        ->and($invitation->expires_at->between(now()->addDays(7)->subMinute(), now()->addDays(7)->addMinute()))->toBeTrue()
        ->and(json_encode($invitation->getAttributes()))->not->toContain($token)->not->toContain('1812345678');

    $sms = $fake->sent()[0];
    expect($sms->to)->toBe(INVITEE_PHONE)
        ->and($sms->locale)->toBe('bn')
        ->and($sms->body)->toContain("Dr. Karim's practice")
        ->and($sms->body)->toContain(route('invitations.show', $token))
        ->and($sms->body)->not->toContain('Karim Uddin');

    $audit = Tenancy::system(fn () => AuditLog::query()->where('action', AuditAction::WorkspaceInvitationCreated)->sole());
    expect($audit->practice_doctor_id)->toBe($practice->id)
        ->and($audit->entity_id)->toBe($invitation->id)
        ->and(json_encode($audit->metadata))->not->toContain('5678')->not->toContain($token);
});

it('invites by email', function () {
    Notification::fake();
    [$owner] = invitationOwner();

    $this->actingAs($owner)->post(route('invitations.store'), ['contact' => 'Assistant@Example.com', 'role' => 'RECEPTIONIST'])
        ->assertSessionHasNoErrors();

    $invitation = allInvitations()[0];

    expect($invitation->channel->value)->toBe('email')
        ->and($invitation->recipient_hint)->toBe('a•••@example.com');

    Notification::assertSentOnDemand(InvitationSent::class,
        fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === 'assistant@example.com');
});

it('validates the contact and the role', function (array $input, string $field) {
    [$owner] = invitationOwner();

    $this->actingAs($owner)->post(route('invitations.store'), [...['contact' => '01812345678', 'role' => 'RECEPTIONIST'], ...$input])
        ->assertSessionHasErrors($field);

    expect(allInvitations())->toBe([]);
})->with([
    'not a phone or email' => [['contact' => 'hello'], 'contact'],
    'foreign number' => [['contact' => '+4479460000000'], 'contact'],
    'owner role' => [['role' => 'PRACTICE_OWNER'], 'role'],
    'unknown role' => [['role' => 'ADMIN'], 'role'],
]);

it('only lets members with member:manage see staff or invite', function () {
    [, $practice] = invitationOwner();
    $receptionist = User::factory()->withPhone()->create();
    joinPracticeAs($practice, $receptionist, PracticeRole::Receptionist);

    $this->actingAs($receptionist)->get(route('staff.index'))->assertForbidden();
    $this->actingAs($receptionist)->post(route('invitations.store'), ['contact' => '01812345678', 'role' => 'RECEPTIONIST'])->assertForbidden();

    expect(allInvitations())->toBe([]);
});

it('sends signed-out and workspace-less users away from the staff page', function () {
    $this->get(route('staff.index'))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get(route('staff.index'))->assertRedirect(route('dashboard'));
});

it('answers the same whether or not the invited number already has an account', function () {
    FakeSmsGateway::install();
    [$owner] = invitationOwner();
    User::factory()->withPhone()->create(['phone' => INVITEE_PHONE]);

    $withAccount = $this->actingAs($owner)->post(route('invitations.store'), ['contact' => INVITEE_PHONE, 'role' => 'RECEPTIONIST']);
    $withoutAccount = $this->actingAs($owner)->post(route('invitations.store'), ['contact' => '01912345678', 'role' => 'RECEPTIONIST']);

    expect($withAccount->getStatusCode())->toBe($withoutAccount->getStatusCode())
        ->and($withAccount->getSession()->get('status'))->toBe('invitation-sent')
        ->and($withoutAccount->getSession()->get('status'))->toBe('invitation-sent');
});

it('inviting the same number again replaces the open invitation instead of adding one', function () {
    $fake = FakeSmsGateway::install();
    [$owner] = invitationOwner();

    $this->actingAs($owner)->post(route('invitations.store'), ['contact' => '01812345678', 'role' => 'RECEPTIONIST']);
    $first = tokenFromSms($fake);
    $this->actingAs($owner)->post(route('invitations.store'), ['contact' => '+8801812345678', 'role' => 'RECEPTIONIST']);
    $second = tokenFromSms($fake);

    expect(allInvitations())->toHaveCount(1)
        ->and(allInvitations()[0]->token_hash)->toBe(hash('sha256', $second))
        ->and($first)->not->toBe($second);
});

it('refuses to invite someone who is already a member', function () {
    [$owner, $practice] = invitationOwner();
    joinPracticeAs($practice, User::factory()->withPhone()->create(['phone' => INVITEE_PHONE]), PracticeRole::Receptionist);

    $this->actingAs($owner)->post(route('invitations.store'), ['contact' => '01812345678', 'role' => 'RECEPTIONIST'])
        ->assertSessionHasErrors(['contact' => 'This person is already in your practice.']);
});

it('caps pending invitations at 20 per workspace', function () {
    FakeSmsGateway::install();
    [$owner] = invitationOwner();

    for ($i = 0; $i < InviteMember::MAX_PENDING; $i++) {
        $this->actingAs($owner)->post(route('invitations.store'), ['contact' => sprintf('0171%07d', $i), 'role' => 'RECEPTIONIST']);
        RateLimiter::clear('workspace-invites:'.$owner->doctorProfile->id);
    }

    expect(allInvitations())->toHaveCount(20);

    $this->actingAs($owner)->post(route('invitations.store'), ['contact' => '01999999999', 'role' => 'RECEPTIONIST'])
        ->assertSessionHasErrors(['contact' => 'You have 20 invitations waiting. Revoke one before sending another.']);

    expect(allInvitations())->toHaveCount(20);
});

it('does not count expired invitations towards the cap', function () {
    FakeSmsGateway::install();
    [$owner, $practice] = invitationOwner();

    Tenancy::system(fn () => Invitation::factory()->count(20)->for($practice, 'practice')->expired()->create());

    $this->actingAs($owner)->post(route('invitations.store'), ['contact' => '01812345678', 'role' => 'RECEPTIONIST'])
        ->assertSessionHasNoErrors();
});

it('limits sending to 10 invitations an hour per workspace, resends included', function () {
    FakeSmsGateway::install();
    [$owner] = invitationOwner();

    for ($i = 0; $i < InviteMember::MAX_PER_HOUR; $i++) {
        $this->actingAs($owner)->post(route('invitations.store'), ['contact' => sprintf('0171%07d', $i), 'role' => 'RECEPTIONIST'])
            ->assertSessionHasNoErrors();
    }

    $this->actingAs($owner)->post(route('invitations.store'), ['contact' => '01999999999', 'role' => 'RECEPTIONIST'])
        ->assertSessionHasErrors('contact');

    $this->actingAs($owner)->post(route('invitations.resend', allInvitations()[0]), ['contact' => '01710000000'])
        ->assertSessionHasErrors(['contact' => 'Too many invitations sent. Try again in 60 minutes.']);

    expect(allInvitations())->toHaveCount(10);
});

it('resends with a new token, so the old link stops working', function () {
    $fake = FakeSmsGateway::install();
    [$owner] = invitationOwner();

    $this->actingAs($owner)->post(route('invitations.store'), ['contact' => '01812345678', 'role' => 'RECEPTIONIST']);
    $old = tokenFromSms($fake);
    $invitation = allInvitations()[0];

    $this->travel(3)->days();

    $this->actingAs($owner)->post(route('invitations.resend', $invitation), ['contact' => '01712345678'])
        ->assertSessionHasErrors(['contact' => 'That is not the number or email this invitation was sent to.']);

    $this->actingAs($owner)->post(route('invitations.resend', $invitation), ['contact' => '01812345678'])
        ->assertSessionHas('status', 'invitation-sent');

    $new = tokenFromSms($fake);
    $invitation = allInvitations()[0];

    expect($new)->not->toBe($old)
        ->and($invitation->token_hash)->toBe(hash('sha256', $new))
        ->and($invitation->expires_at->between(now()->addDays(7)->subMinute(), now()->addDays(7)->addMinute()))->toBeTrue()
        ->and(Tenancy::system(fn () => AuditLog::query()->where('action', AuditAction::WorkspaceInvitationResent)->count()))->toBe(1);

    $this->post(route('logout'));
    $this->get(route('invitations.show', $old))->assertInertia(fn ($page) => $page->where('state', 'invalid'));
    $this->get(route('invitations.show', $new))->assertInertia(fn ($page) => $page->where('state', 'pending'));
});

it('revokes an invitation so its link stops working', function () {
    $fake = FakeSmsGateway::install();
    [$owner] = invitationOwner();

    $this->actingAs($owner)->post(route('invitations.store'), ['contact' => '01812345678', 'role' => 'RECEPTIONIST']);
    $token = tokenFromSms($fake);

    $this->actingAs($owner)->delete(route('invitations.destroy', allInvitations()[0]))
        ->assertSessionHas('status', 'invitation-revoked');

    expect(allInvitations()[0]->revoked_at)->not->toBeNull()
        ->and(Tenancy::system(fn () => AuditLog::query()->where('action', AuditAction::WorkspaceInvitationRevoked)->count()))->toBe(1);

    $this->post(route('logout'));
    $this->get(route('invitations.show', $token))->assertInertia(fn ($page) => $page->where('state', 'revoked'));

    $this->actingAs($owner)->post(route('invitations.resend', allInvitations()[0]), ['contact' => '01812345678'])->assertNotFound();
});

it('returns 404 when resending or revoking another workspace\'s invitation', function () {
    [$owner] = invitationOwner();
    [, $otherPractice] = invitationOwner();
    $foreign = Tenancy::system(fn () => Invitation::factory()->for($otherPractice, 'practice')->create());

    $this->actingAs($owner)->post(route('invitations.resend', $foreign->id), ['contact' => '01812345678'])->assertNotFound();
    $this->actingAs($owner)->delete(route('invitations.destroy', $foreign->id))->assertNotFound();

    expect(Tenancy::system(fn () => $foreign->fresh()->revoked_at))->toBeNull();
});

it('caps the practice name so the invitation SMS always fits', function () {
    $fake = FakeSmsGateway::install();
    [$owner] = invitationOwner(str_repeat('চ', 60));

    $this->actingAs($owner)->post(route('invitations.store'), ['contact' => '01812345678', 'role' => 'RECEPTIONIST'])
        ->assertSessionHasNoErrors();

    expect($fake->sent())->toHaveCount(1);
});

it('does not offer staff management for organization workspaces in V1', function () {
    $user = User::factory()->create();
    joinOrganization($user, OrganizationRole::Owner);

    $this->actingAs($user)->get(route('staff.index'))->assertNotFound();
    $this->actingAs($user)->post(route('invitations.store'), ['contact' => '01812345678', 'role' => 'RECEPTIONIST'])->assertNotFound();
});

it('gives every factory-made invitation a practice', function () {
    $practice = DoctorProfile::factory()->create();
    $invitation = Tenancy::system(fn () => Invitation::factory()->for($practice, 'practice')->create());

    expect($invitation->practice_doctor_id)->toBe($practice->id);
});
