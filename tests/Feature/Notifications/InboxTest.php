<?php

use App\Domain\Notifications\Notifications\InvitationSent;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

function invite(User $user, string $workspace = 'Demo Clinic'): void
{
    $user->notify(new InvitationSent($workspace, 'Dr. Rahman', 'https://medikrom.test/i/abc'));
}

beforeEach(fn () => Mail::fake());

it('sends guests to the login page', function () {
    $this->get(route('notifications.index'))->assertRedirect(route('login'));
});

it('writes the inbox row at once with the event and variables, not rendered text', function () {
    $user = User::factory()->create();

    invite($user);

    $row = $user->notifications()->sole();

    expect($row->type)->toBe('invitation.sent')
        ->and($row->data)->toBe([
            'event' => 'invitation.sent',
            'variables' => ['workspace' => 'Demo Clinic', 'inviter' => 'Dr. Rahman'],
        ]);
});

it('renders the inbox in the viewer language, unread first then newest', function () {
    $user = User::factory()->create();
    invite($user, 'Old Clinic');
    $this->travel(1)->minutes();
    invite($user, 'Read Clinic');
    $this->travel(1)->minutes();
    invite($user, 'New Clinic');
    $user->notifications()->where('data->variables->workspace', 'Read Clinic')->sole()->markAsRead();

    $this->actingAs($user)->get(route('notifications.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('notifications/index')
            ->has('notifications', 3)
            ->where('notifications.0.title', 'Invitation to New Clinic')
            ->where('notifications.0.read', false)
            ->where('notifications.1.title', 'Invitation to Old Clinic')
            ->where('notifications.2.title', 'Invitation to Read Clinic')
            ->where('notifications.2.read', true)
            ->where('notifications.0.body', 'Dr. Rahman invited you to join New Clinic.'));

    $user->forceFill(['locale' => 'bn'])->save();

    $this->actingAs($user)->get(route('notifications.index'))
        ->assertInertia(fn ($page) => $page->where('notifications.0.title', 'New Clinic-এ আমন্ত্রণ'));
});

it('shows only the viewer\'s own notifications', function () {
    $user = User::factory()->create();
    invite(User::factory()->create());

    $this->actingAs($user)->get(route('notifications.index'))
        ->assertInertia(fn ($page) => $page->has('notifications', 0)->where('unreadNotifications', 0));
});

it('shares the unread count with signed-in pages only', function () {
    $user = User::factory()->create();
    invite($user);
    invite($user);

    $this->actingAs($user)->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page->where('unreadNotifications', 2));

    auth()->logout();

    $this->get(route('home'))->assertInertia(fn ($page) => $page->where('unreadNotifications', null));
});

it('marks one notification read', function () {
    $user = User::factory()->create();
    invite($user);
    invite($user);
    $notification = $user->notifications()->first();

    $this->actingAs($user)->patch(route('notifications.update', $notification->id))->assertRedirect();

    expect($notification->fresh()->read_at)->not->toBeNull()
        ->and($user->unreadNotifications()->count())->toBe(1);
});

it('marks all notifications read', function () {
    $user = User::factory()->create();
    invite($user);
    invite($user);

    $this->actingAs($user)->post(route('notifications.read-all.store'))->assertRedirect();

    expect($user->unreadNotifications()->count())->toBe(0);
});

it('cannot mark another user\'s notification read', function () {
    $other = User::factory()->create();
    invite($other);
    $notification = $other->notifications()->sole();

    $this->actingAs(User::factory()->create())->patch(route('notifications.update', $notification->id))->assertNotFound();

    expect($notification->fresh()->read_at)->toBeNull();
});

it('keeps the invitation link out of the inbox row', function () {
    $user = User::factory()->create();

    invite($user);

    expect(json_encode($user->notifications()->sole()->data))->not->toContain('medikrom.test/i/abc');
});

it('answers 404 for a notification id that is not a uuid', function () {
    $this->actingAs(User::factory()->create())->patch('/notifications/not-a-uuid')->assertNotFound();
});
