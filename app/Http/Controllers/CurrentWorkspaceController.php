<?php

namespace App\Http\Controllers;

use App\Http\Middleware\ResolveTenant;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class CurrentWorkspaceController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $memberships = ($request->user() ?? abort(401))->workspaces();

        $validated = $request->validate([
            'workspace' => ['required', 'string', function (string $attribute, mixed $value, Closure $fail) use ($memberships) {
                if (ResolveTenant::find($memberships, $value) === null) {
                    $fail('validation.exists')->translate();
                }
            }],
        ]);

        $membership = ResolveTenant::find($memberships, $validated['workspace']) ?? abort(422);
        $workspace = $membership->workspace;

        Cookie::queue(Cookie::make(
            ResolveTenant::COOKIE,
            (string) $workspace,
            minutes: 60 * 24 * 365,
            httpOnly: true,
            sameSite: 'lax',
        ));

        // Only the picker was reached through a redirect that stored url.intended; the
        // header switcher stays on the page it was used from.
        return $request->input('from') === 'picker'
            ? redirect()->intended(route('dashboard'))
            : redirect()->back(fallback: route('dashboard'));
    }
}
