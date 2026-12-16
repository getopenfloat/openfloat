<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AccountState;
use App\Enums\ListingKind;
use App\Enums\ReportState;
use App\Http\Controllers\Controller;
use App\Models\CreditMovement;
use App\Models\Listing;
use App\Models\ListingReport;
use App\Models\ModerationAction;
use App\Models\Purchase;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    private const PERIODS = [7, 30, 90];

    public function __invoke(Request $request): View
    {
        $now = now();
        $period = $request->query('days');
        $days = in_array($period, array_map('strval', self::PERIODS), true) ? (int) $period : 30;
        $actions = $request->query('tab') === 'actions';
        $totalUsers = User::whereIn('state', [AccountState::Active, AccountState::Blocked])->count();
        $listingKindStats = Listing::activeForMarket()->select('kind')->selectRaw('count(*) as total')
            ->groupBy('kind')->toBase()->pluck('total', 'kind');
        $openReports = ListingReport::where('state', ReportState::Open);
        $pendingCount = $openReports->count();
        $reports = $openReports->oldest('created_at')->oldest('id')
            ->when($actions, fn (Builder $query) => $query->with('listing'))
            ->limit($actions ? 5 : 1)->get();

        return view('admin.home', [
            'date' => $now,
            'days' => $days,
            'periods' => self::PERIODS,
            'actions' => $actions,
            'totalUsers' => $totalUsers,
            'activeListings' => $listingKindStats->sum(),
            'totalBalance' => CreditMovement::sum('amount'),
            'pendingReportsCount' => $pendingCount,
            'userCountTrend' => $this->weeklyUserCountTrend($now, $totalUsers),
            'pendingReports' => $reports,
            'recentActions' => $actions ? ModerationAction::with(['administrator', 'user', 'listing'])
                ->latest('created_at')->latest('id')->limit(5)->get() : null,
            'distribution' => [
                'Fixed Price' => $listingKindStats->get(ListingKind::FixedPrice->value, 0),
                'Auctions' => $listingKindStats->get(ListingKind::Auction->value, 0),
            ],
            'charts' => $actions ? null : $this->charts($now, $days),
        ]);
    }

    // return an array with the data for the charts in the admin dashboard
    private function charts(CarbonInterface $now, int $days): array
    {
        $end = $now->copy()->startOfDay()->addDay();
        $start = $end->copy()->subDays($days);
        $dates = collect(range(0, $days - 1))->map(fn (int $offset) => $start->copy()->addDays($offset));

        // Align all series on UTC calendar days, including days with no events.
        $daily = function (Builder $query, string $column) use ($start, $end, $dates) {
            $counts = $query->where($column, '>=', $start)->where($column, '<', $end)
                ->selectRaw("date($column at time zone 'UTC') as day, count(*) as total")
                ->groupBy('day')->pluck('total', 'day');

            return $dates->map(fn ($date) => $counts->get($date->toDateString(), 0));
        };

        return [
            'labels' => $dates->map(fn ($date) => $date->format('j M')),
            'market' => [
                'Listings published' => $daily(Listing::query(), 'published_at'),
                'Purchases' => $daily(Purchase::query(), 'created_at'),
            ],
            'reports' => [
                'Received' => $daily(ListingReport::query(), 'created_at'),
                'Reviewed' => $daily(ListingReport::query(), 'reviewed_at'),
            ],
        ];
    }

    /**
     * Compare the number of users now with the number seven days ago.
     *
     * An account counted seven days ago had been created by then and was not yet closed.
     * Blocking has no timestamp, so blocked accounts are counted like active ones in both periods.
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
