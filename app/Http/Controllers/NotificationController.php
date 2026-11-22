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

    // 0 hours resumes notifications; "off" snoozes until the user resumes them.
    public function snooze(Request $request): RedirectResponse
    {
        $hours = $request->validate(['hours' => ['required', 'in:0,1,8,24,off']])['hours'];

        $user = $request->user();
        $user->notificationSettings()->update([
            'snoozed_until' => match ((string) $hours) {
                '0' => null,
                'off' => now()->addYears(100),
                default => now()->addHours((int) $hours),
            },
        ]);
        $user->unsetRelation('notificationSettings');

        return back();
    }
}
