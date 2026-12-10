<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use PDO;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NotificationController extends Controller
{
    private const PREFERENCES = [
        'follow_bid' => 'New bid',
        'follow_ending' => 'Auction ending soon',
        'follow_ended' => 'Auction ended',
        'follow_deleted' => 'Auction deleted',
        'follow_stopped' => 'Auction stopped',
        'follow_winner' => 'Winner announced',
    ];

    public function editSettings(Request $request): View
    {
        return view('pages.notification-settings', [
            'settings' => $request->user()->notificationSettings,
            'preferences' => self::PREFERENCES,
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $preferences = $request->validate(
            array_fill_keys(array_keys(self::PREFERENCES), ['required', 'boolean']),
            [],
            self::PREFERENCES,
        );

        $request->user()->notificationSettings->update($preferences);

        return redirect()->route('notifications.settings')->with('success', 'Your notification preferences have been saved.');
    }

    public function events(Request $request): StreamedResponse
    {
        // Keep the background request from replacing the previous page URL.
        $request->headers->set('X-Requested-With', 'XMLHttpRequest');
        $recipient = (string) $request->user()->id;

        return response()->stream(function () use ($recipient): void {
            set_time_limit(90);
            $pdo = DB::connection()->getPdo();
            $pdo->exec('LISTEN openfloat_notification_changed');

            try {
                $this->sendPopover();
                $endsAt = microtime(true) + ListingLiveController::streamSeconds();

                while (! connection_aborted() && microtime(true) < $endsAt) {
                    $notification = $pdo->pgsqlGetNotify(PDO::FETCH_ASSOC, 1000);
                    if ($notification === false) {
                        $this->sendFrame(': keep-alive');
                    } elseif ($notification['payload'] === $recipient) {
                        $this->sendPopover();
                    }
                }
            } finally {
                $pdo->exec('UNLISTEN openfloat_notification_changed');
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache, no-store',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    // Called when the user opens the notifications panel.
    public function read(Request $request): Response
    {
        $request->user()->notifications()->whereNull('read_at')->update(['read_at' => DB::raw('clock_timestamp()')]);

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

    private function sendPopover(): void
    {
        $html = view('components.notifications-popover')->render();
        $this->sendFrame('data: '.json_encode($html, JSON_THROW_ON_ERROR));
    }

    private function sendFrame(string $frame): void
    {
        echo $frame."\n\n";

        if (ob_get_level() > 0) {
            ob_flush();
        }
        flush();
    }
}
