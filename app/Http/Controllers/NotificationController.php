<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class NotificationController extends Controller
{
    // Called when the user opens the notifications panel.
    public function read(Request $request): Response
    {
        $request->user()->notifications()->whereNull('read_at')->update(['read_at' => now()]);

        return response()->noContent();
    }

    // 0 hours resumes notifications.
    public function snooze(Request $request): RedirectResponse
    {
        $hours = (int) $request->validate(['hours' => ['required', 'in:0,1,8,24']])['hours'];

        $request->user()->notificationSettings()->update([
            'snoozed_until' => $hours ? now()->addHours($hours) : null,
        ]);

        return back();
    }
}
