<?php

namespace App\Http\Controllers;

use App\Enums\AccountState;
use App\Enums\ReportState;
use App\Models\Listing;
use App\Models\ListingReport;
use App\Models\ModerationAction;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\View\View;

class AdminHomeController extends Controller
{
    public function __invoke(): View
    {
        $now = now();

        return view('admin.home', [
            'totalUsers' => User::whereIn('state', [AccountState::Active, AccountState::Blocked])->count(),
            'activeListings' => Listing::activeForMarket()->count(),
            'pendingReportsCount' => ListingReport::where('state', ReportState::Open)->count(),
            'registrationTrend' => $this->weeklyRegistrationTrend($now),
            'pendingReports' => ListingReport::with('listing')
                ->where('state', ReportState::Open)
                ->oldest('created_at')->orderBy('id')->limit(5)->get(),
            'recentActions' => ModerationAction::with(['administrator', 'user', 'listing'])
                ->latest('created_at')->orderByDesc('id')->limit(5)->get(),
        ]);
    }

    /**
     * Compare registrations in two adjacent seven-day periods.
     *
     * @return array{current: int, previous: int, percentage: float}
     */
    private function weeklyRegistrationTrend(CarbonInterface $now): array
    {
        $weekAgo = $now->copy()->subDays(7);
        $current = User::whereBetween('created_at', [$weekAgo, $now])->count();
        $previous = User::where('created_at', '>=', $now->copy()->subDays(14))
            ->where('created_at', '<', $weekAgo)->count();

        return [
            'current' => $current,
            'previous' => $previous,
            'percentage' => $previous > 0
                ? round(($current - $previous) / $previous * 100, 1)
                : 0.0,
        ];
    }
}
