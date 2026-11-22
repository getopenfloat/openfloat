<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AccountState;
use App\Enums\ReportState;
use App\Http\Controllers\Controller;
use App\Models\CreditMovement;
use App\Models\Listing;
use App\Models\ListingReport;
use App\Models\ModerationAction;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $now = now();

        $totalUsers = User::whereIn('state', [AccountState::Active, AccountState::Blocked])->count();

        return view('admin.home', [
            'totalUsers' => $totalUsers,
            'activeListings' => Listing::activeForMarket()->count(),
            'totalBalance' => CreditMovement::sum('amount'),
            'pendingReportsCount' => ListingReport::where('state', ReportState::Open)->count(),
            'userCountTrend' => $this->weeklyUserCountTrend($now, $totalUsers),
            'pendingReports' => ListingReport::with('listing')
                ->where('state', ReportState::Open)
                ->oldest('created_at')->orderBy('id')->limit(5)->get(),
            'recentActions' => ModerationAction::with(['administrator', 'user', 'listing'])
                ->latest('created_at')->orderByDesc('id')->limit(5)->get(),
        ]);
    }

    /**
     * Compare the number of users now with the number seven days ago.
     *
     * An account counted seven days ago had been created by then and was not yet closed.
     * Blocking has no timestamp, so blocked accounts are counted like active ones in both periods.
     *
     * @return array{current: int, previous: int, percentage: float}
     */
    private function weeklyUserCountTrend(CarbonInterface $now, int $current): array
    {
        $weekAgo = $now->copy()->subDays(7);
        $previous = User::where('created_at', '<', $weekAgo)
            ->where(fn ($query) => $query->whereNull('closed_at')->orWhere('closed_at', '>=', $weekAgo))
            ->count();

        return [
            'current' => $current,
            'previous' => $previous,
            'percentage' => $previous > 0
                ? round(($current - $previous) / $previous * 100, 1)
                : 0.0,
        ];
    }
}
