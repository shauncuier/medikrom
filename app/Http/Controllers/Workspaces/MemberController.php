<?php

namespace App\Http\Controllers\Workspaces;

use App\Domain\Doctors\Models\PracticeMember;
use App\Domain\Doctors\PracticeRole;
use App\Domain\Tenancy\TenantContext;
use App\Domain\Workspaces\ActionRefused;
use App\Domain\Workspaces\Invitations\Invitation;
use App\Domain\Workspaces\Invitations\InviteMember;
use App\Domain\Workspaces\Members\ChangeRole;
use App\Domain\Workspaces\Members\RemoveMember;
use App\Http\Controllers\Controller;
use App\Http\Middleware\ResolveTenant;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Settings → Staff (member:manage): members of the current practice and its open invitations;
 * change role, remove. Leaving is open to every member. The last-owner rule is enforced in the
 * domain actions, not here.
 */
class MemberController extends Controller
{
    use ResolvesCurrentPractice;

    public function index(Request $request): Response
    {
        $practice = $this->currentPractice();
        $userId = $this->signedInUser($request)->id;

        $members = PracticeMember::query()
            ->where('practice_doctor_id', $practice->id)
            ->with('user:id,name,phone,email')
            ->get()
            ->sortBy([
                fn (PracticeMember $a, PracticeMember $b) => ($b->user_id === $practice->user_id) <=> ($a->user_id === $practice->user_id),
                fn (PracticeMember $a, PracticeMember $b) => ($a->role === PracticeRole::Owner ? 0 : 1) <=> ($b->role === PracticeRole::Owner ? 0 : 1),
                fn (PracticeMember $a, PracticeMember $b) => strnatcasecmp((string) $a->user?->name, (string) $b->user?->name),
            ])
            ->values()
            ->map(fn (PracticeMember $member) => [
                'id' => $member->id,
                'name' => (string) $member->user?->name,
                'contact' => self::maskedContact($member),
                'role' => $member->role->value,
                'isYou' => $member->user_id === $userId,
                'isFounder' => $member->user_id === $practice->user_id,
            ]);

        $invitations = Invitation::query()->open()->latest()->get()->map(fn (Invitation $invitation) => [
            'id' => $invitation->id,
            'recipient' => $invitation->displayRecipient(),
            'channel' => $invitation->channel->value,
            'role' => $invitation->role,
            'state' => $invitation->state()->value,
            'expiresAt' => $invitation->expires_at->toIso8601String(),
        ]);

        return Inertia::render('settings/staff', [
            'practiceName' => $practice->workspaceName(),
            'members' => $members,
            'invitations' => $invitations,
            'roles' => array_map(fn (PracticeRole $role) => $role->value, PracticeRole::cases()),
            'inviteRoles' => [PracticeRole::Receptionist->value],
            'limits' => ['pending' => InviteMember::MAX_PENDING, 'perHour' => InviteMember::MAX_PER_HOUR],
            'status' => $request->session()->get('status'),
        ]);
    }

    public function update(Request $request, string $member, ChangeRole $changeRole): RedirectResponse
    {
        $membership = $this->memberOfCurrentPractice($member);

        $validated = $request->validate([
            'role' => ['required', Rule::enum(PracticeRole::class)],
        ]);

        try {
            $changeRole($membership, PracticeRole::from($validated['role']));
        } catch (ActionRefused $refused) {
            throw ValidationException::withMessages(['member' => $refused->translated()]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('app.staff.status.role-changed')]);

        return back()->with('status', 'role-changed');
    }

    public function destroy(string $member, RemoveMember $removeMember): RedirectResponse
    {
        $membership = $this->memberOfCurrentPractice($member);

        try {
            $removeMember($membership, 'removed');
        } catch (ActionRefused $refused) {
            throw ValidationException::withMessages(['member' => $refused->translated()]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('app.staff.status.member-removed')]);

        return back()->with('status', 'member-removed');
    }

    public function leave(Request $request, RemoveMember $removeMember): RedirectResponse
    {
        $practice = $this->currentPractice();
        $membership = PracticeMember::query()
            ->where('practice_doctor_id', $practice->id)
            ->where('user_id', $this->signedInUser($request)->id)
            ->firstOrFail();

        try {
            $removeMember($membership, 'left');
        } catch (ActionRefused $refused) {
            throw ValidationException::withMessages(['member' => $refused->translated()]);
        }

        app(TenantContext::class)->clear();
        Cookie::queue(Cookie::forget(ResolveTenant::COOKIE));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('app.dashboard.workspace_left')]);

        return redirect()->route('dashboard')->with('status', 'workspace-left');
    }

    /** "•••• 5678" for phone accounts, "a•••@example.com" for email accounts. */
    private static function maskedContact(PracticeMember $member): string
    {
        $user = $member->user;

        if ($user?->phone !== null) {
            return '•••• '.Phone::lastFour($user->phone);
        }

        $email = (string) $user?->email;

        return str_contains($email, '@') ? mb_substr($email, 0, 1).'•••@'.explode('@', $email, 2)[1] : '';
    }
}
