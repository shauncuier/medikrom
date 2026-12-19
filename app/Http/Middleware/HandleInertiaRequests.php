<?php

namespace App\Http\Middleware;

use App\Domain\Auth\PlatformRole;
use App\Domain\Doctors\Models\DoctorProfile;
use App\Domain\Tenancy\Permission;
use App\Domain\Tenancy\TenantContext;
use App\Domain\Tenancy\WorkspaceMembership;
use App\Domain\Tenancy\WorkspaceType;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Middleware;
use Inertia\OnceProp;
use Inertia\Support\Header;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
            ],
            'workspace' => fn () => $this->currentWorkspace($request)?->toArray(),
            'workspaces' => fn () => $this->workspaces($request)
                ->map(fn (WorkspaceMembership $membership) => $membership->toArray())
                ->all(),
            'permissions' => fn () => array_map(
                fn (Permission $permission) => $permission->value,
                app(TenantContext::class)->permissions(),
            ),
            'isPracticeDoctor' => fn () => $this->isPracticeDoctor($request),
            'isSuperAdmin' => fn () => $request->user()?->hasPlatformRole(PlatformRole::SuperAdmin) ?? false,
            'unreadNotifications' => fn () => $request->user()?->unreadNotifications()->count(),
            'locale' => fn () => app()->getLocale(),
            'translations' => $this->translations($request),
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    /**
     * Sent once per locale. The client keeps every once-key it has seen but holds only one
     * locale's strings, so after a language change it cannot tell which: resend from then on.
     */
    private function translations(Request $request): OnceProp
    {
        $key = 'translations.'.app()->getLocale();
        $seen = explode(',', (string) $request->header(Header::EXCEPT_ONCE_PROPS, ''));
        $switched = array_filter($seen, fn (string $once) => str_starts_with($once, 'translations.') && $once !== $key);

        return Inertia::once(fn () => trans('app'))->as($key)->fresh($switched !== []);
    }

    /** Whether the current workspace is the signed-in user's own practice (doctor profile and verification pages). */
    private function isPracticeDoctor(Request $request): bool
    {
        $workspace = app(TenantContext::class)->workspace();
        $user = $request->user();

        return $user instanceof User
            && $workspace?->type === WorkspaceType::Practice
            && DoctorProfile::query()->whereKey($workspace->id)->where('user_id', $user->id)->exists();
    }

    private function currentWorkspace(Request $request): ?WorkspaceMembership
    {
        $workspace = app(TenantContext::class)->workspace();

        return $workspace === null ? null : $this->workspaces($request)->first(
            fn (WorkspaceMembership $membership) => (string) $membership->workspace === (string) $workspace,
        );
    }

    /** @return Collection<int, WorkspaceMembership> */
    private function workspaces(Request $request): Collection
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return collect();
        }

        if (! $request->attributes->has('workspaces')) {
            $request->attributes->set('workspaces', $user->workspaces());
        }

        return $request->attributes->get('workspaces');
    }
}
