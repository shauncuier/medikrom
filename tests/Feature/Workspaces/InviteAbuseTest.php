<?php

use App\Domain\Doctors\PracticeRole;
use App\Domain\Notifications\Notifications\InvitationSent;
use App\Domain\Notifications\Sms\FakeSmsGateway;
use App\Domain\Tenancy\Tenancy;
use App\Domain\Tenancy\Workspace;
use App\Domain\Tenancy\WorkspaceType;
use App\Domain\Workspaces\ActionRefused;
use App\Domain\Workspaces\Invitations\Invitation;
use App\Domain\Workspaces\Invitations\InviteMember;
use App\Domain\Workspaces\Invitations\Recipient;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Testing\TestResponse;

function abuseOwner(): array
{
    $owner = User::factory()->withPhone()->withTwoFactor()->create();

    return [$owner, ownPractice($owner, 'Practice')];
}

function inviteFrom(User $owner, string $contact): TestResponse
{
    return test()->actingAs($owner)->post(route('invitations.store'), ['contact' => $contact, 'role' => 'RECEPTIONIST']);
}

it('sends one number at most 3 invitations a day across all workspaces', function () {
    $fake = FakeSmsGateway::install();

    foreach (range(1, 3) as $i) {
        [$owner] = abuseOwner();
        inviteFrom($owner, '01812345678')->assertSessionHasNoErrors();
    }

    [$fourth] = abuseOwner();
    inviteFrom($fourth, '01812345678')
        ->assertSessionHasErrors(['contact' => 'This number or email has had too many invitations today. Try again tomorrow.']);

    expect($fake->sent())->toHaveCount(3);

    $this->travel(1)->days();
    inviteFrom($fourth, '01812345678')->assertSessionHasNoErrors();
});

it('counts resends towards the per-recipient cap, and the cap is configurable', function () {
    config(['security.invites_per_recipient_per_day' => 2]);
    FakeSmsGateway::install();
    [$owner] = abuseOwner();

    inviteFrom($owner, '01812345678')->assertSessionHasNoErrors();
    inviteFrom($owner, '01812345678')->assertSessionHasNoErrors();
    inviteFrom($owner, '01812345678')->assertSessionHasErrors('contact');
});

it('sends at most 20 invitations a day from one workspace, configurable', function () {
    config(['security.invites_per_workspace_per_day' => 3]);
    FakeSmsGateway::install();
    [$owner] = abuseOwner();

    foreach (range(1, 3) as $i) {
        inviteFrom($owner, sprintf('0171%07d', $i))->assertSessionHasNoErrors();
    }

    inviteFrom($owner, '01719999999')
        ->assertSessionHasErrors(['contact' => 'This practice has sent too many invitations today. Try again tomorrow.']);

    expect(config('security.invites_per_workspace_per_day'))->toBe(3)
        ->and(InviteMember::MAX_PER_HOUR)->toBe(10);
});

it('defaults the daily caps to 3 per recipient and 20 per workspace', function () {
    expect(config('security.invites_per_recipient_per_day'))->toBe(3)
        ->and(config('security.invites_per_workspace_per_day'))->toBe(20);
});

it('gives back what a refused send claimed', function () {
    config(['security.invites_per_recipient_per_day' => 1]);
    FakeSmsGateway::install();
    [$owner, $practice] = abuseOwner();

    inviteFrom($owner, '01812345678')->assertSessionHasNoErrors();
    inviteFrom($owner, '01812345678')->assertSessionHasErrors('contact');

    expect(RateLimiter::attempts('workspace-invites:'.$practice->id))->toBe(1)
        ->and(RateLimiter::attempts('workspace-invites-day:'.$practice->id))->toBe(1);
});

it('refuses to send invitations while staff MFA is required and the inviter has none', function () {
    config(['security.require_mfa_for_staff' => true]);
    $fake = FakeSmsGateway::install();
    $owner = User::factory()->withPhone()->create();
    $practice = ownPractice($owner, 'Practice');
    enterWorkspace(new Workspace(WorkspaceType::Practice, $practice->id));

    expect(fn () => app(InviteMember::class)->invite($practice, $owner, Recipient::phone('+8801812345678'), PracticeRole::Receptionist))
        ->toThrow(ActionRefused::class);

    expect($fake->sent())->toBe([])
        ->and(Tenancy::system(fn () => Invitation::query()->count()))->toBe(0);
});

it('lets an inviter with MFA send while staff MFA is required', function () {
    config(['security.require_mfa_for_staff' => true]);
    $fake = FakeSmsGateway::install();
    [$owner] = abuseOwner();

    inviteFrom($owner, '01812345678')->assertSessionHasNoErrors();

    expect($fake->sent())->toHaveCount(1);
});

it('keeps one open invitation when two invites for the same number race', function () {
    FakeSmsGateway::install();
    [$owner, $practice] = abuseOwner();
    $recipient = Recipient::phone('+8801812345678');

    $raced = false;
    Invitation::creating(function () use (&$raced, $practice, $recipient) {
        if ($raced) {
            return;
        }
        $raced = true;
        Tenancy::system(fn () => Invitation::factory()->for($practice, 'practice')->recipient($recipient->address)->create());
    });

    inviteFrom($owner, '01812345678')->assertSessionHasNoErrors()->assertSessionHas('status', 'invitation-sent');

    expect(Tenancy::system(fn () => Invitation::query()->open()->count()))->toBe(1);
});

it('treats an email member as already in the practice whatever the case', function () {
    [$owner, $practice] = abuseOwner();
    joinPracticeAs($practice, User::factory()->create(['email' => 'Assistant@Example.com']), PracticeRole::Receptionist);

    inviteFrom($owner, 'assistant@example.com')
        ->assertSessionHasErrors(['contact' => 'This person is already in your practice.']);
});

it('keeps an unsafe inviter account name out of the invitation email', function (string $name, string $expected) {
    Notification::fake();
    $owner = User::factory()->withPhone()->withTwoFactor()->create(['name' => $name]);
    ownPractice($owner, 'Gulshan Chamber');

    inviteFrom($owner, 'assistant@example.com')->assertSessionHasNoErrors();

    Notification::assertSentOnDemand(
        InvitationSent::class,
        fn ($notification) => $notification->inviterName === $expected,
    );
})->with([
    'unsafe' => ['Visit evil.click now', 'Gulshan Chamber'],
    'safe' => ['Karim Uddin', 'Karim Uddin'],
]);

it('retries once when the competing open invitation is gone, and refuses cleanly if it keeps failing', function (int $failures, bool $succeeds) {
    FakeSmsGateway::install();
    [$owner] = abuseOwner();

    $left = $failures;
    Invitation::creating(function () use (&$left) {
        if ($left-- > 0) {
            throw new UniqueConstraintViolationException('sqlite', 'insert into invitations', [], new PDOException('UNIQUE constraint failed'));
        }
    });

    $response = inviteFrom($owner, '01812345678');

    if ($succeeds) {
        $response->assertSessionHasNoErrors();
        expect(Tenancy::system(fn () => Invitation::query()->open()->count()))->toBe(1);
    } else {
        $response->assertSessionHasErrors(['contact' => 'Something changed while sending. Try again.']);
        expect(Tenancy::system(fn () => Invitation::query()->count()))->toBe(0);
    }
})->with([
    'one failure' => [1, true],
    'repeated failures' => [5, false],
]);
