<?php

namespace App\Http\Middleware;

use App\Domain\Tenancy\Permission;
use App\Domain\Tenancy\TenantContext;
use App\Domain\Tenancy\WorkspaceMembership;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Middleware;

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
            'locale' => fn () => app()->getLocale(),
            'translations' => fn () => trans('app'),
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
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
