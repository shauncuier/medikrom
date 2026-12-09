<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReadAllNotificationsController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        ($request->user() ?? abort(401))->unreadNotifications()->update(['read_at' => now()]);

        return back();
    }
}
