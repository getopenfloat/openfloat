<?php

namespace App\Http\Controllers;

use App\Enums\ReportState;
use App\Models\Listing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ListingReportController extends Controller
{
    public function store(Request $request, Listing $listing): RedirectResponse
    {
        Gate::authorize('report', $listing);
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);

        if ($listing->reports()->where('reporter_id', $request->user()->id)->where('state', ReportState::Open)->exists()) {
            return back()->with('info', 'You have already reported this listing. An administrator will review it.');
        }

        $report = $listing->reports()->make(['reason' => $data['reason']]);
        $report->reporter()->associate($request->user());
        $report->save();

        return back()->with('success', 'Report sent. An administrator will be on it!');
    }
}
