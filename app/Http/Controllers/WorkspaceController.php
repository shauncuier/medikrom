<?php

namespace App\Http\Controllers;

use App\Domain\Tenancy\WorkspaceMembership;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WorkspaceController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('workspaces/index', [
            'workspaces' => ($request->user() ?? abort(401))->workspaces()
                ->map(fn (WorkspaceMembership $membership) => $membership->toArray())
                ->all(),
        ]);
    }
}
