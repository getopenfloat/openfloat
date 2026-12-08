<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReportState;
use App\Http\Controllers\Controller;
use App\Models\ListingReport;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReportsController extends Controller
{
    public function index(Request $request): Response|RedirectResponse
    {
        $validator = $this->filterValidator($request);
        if ($validator->fails()) {
            return $request->ajax()
                ? response(implode("\n", $validator->errors()->all()), 422, ['Content-Type' => 'text/plain'])
                : to_route('admin.reports')->withErrors($validator);
        }
        $listParams = $validator->validated();
        $state = ReportState::tryFrom($listParams['state'] ?? '');
        $filters = Arr::only($listParams, ['query', 'state']);
        $search = $filters['query'] ?? null;

        $query = ListingReport::with(['listing.snapshot.instance.variant.item', 'reporter'])
            ->when($state, fn ($query) => $query->where('state', $state));

        if ($search !== null) {
            $pattern = "%{$search}%";

            $query->where(function (Builder $matches) use ($search, $pattern) {
                $matches->whereHas('listing', fn (Builder $listing) => $listing->whereLike('title', $pattern))
                    ->orWhereHas('reporter', fn (Builder $reporter) => $reporter->whereLike('display_name', $pattern));

                if (ctype_digit($search)) {
                    $matches->orWhereRaw('listing_id::text = ?', [$search]);
                }
            });
        }

        $reports = $query->latest('created_at')->orderByDesc('id')->paginate(8)->appends($filters);

        if ($reports->currentPage() > $reports->lastPage()) {
            return to_route('admin.reports', [...$filters, 'page' => $reports->lastPage()]);
        }

        $view = $request->ajax() ? 'admin.partials.reports-table' : 'admin.reports';

        return response()->view($view, compact('reports', 'state', 'listParams'))
            ->header('Cache-Control', 'no-cache, no-store');
    }

    public function show(Request $request, ListingReport $report): View
    {
        $report->load(['listing.snapshot.instance.variant.item', 'reporter', 'reviewer']);

        return view('admin.inspect-report', [
            'report' => $report,
            'listParams' => $this->listParams($request),
        ]);
    }

    public function review(Request $request, ListingReport $report): Response|RedirectResponse
    {
        $input = $request->post();
        // Accept the original report field from clients using the earlier API.
        $input += ['reason' => $input['decision_reason'] ?? null];

        $validator = Validator::make($input, [
            'decision' => ['required', Rule::enum(ReportState::class)->only([ReportState::Resolved, ReportState::Dismissed])],
            'reason' => ['required', 'string', 'regex:/\S/u'],
        ], [
            'reason.required' => 'Enter a moderation reason.',
            'reason.regex' => 'Enter a moderation reason.',
        ]);

        if ($validator->fails()) {
            return $this->fail($request, $report, $validator->errors()->first());
        }

        $data = $validator->validated();
        $decision = ReportState::from($data['decision']);
        if (! $report->review($decision, $request->user('admin'), $data['reason'])) {
            return $this->fail($request, $report, 'This report has already been reviewed.');
        }

        return to_route('admin.reports.show', ['report' => $report, ...$this->listParams($request)])
            ->withSuccess($decision === ReportState::Resolved ? 'Report resolved.' : 'Report dismissed.');
    }

    // Redirects back to the report with the error, as action resources never render a page.
    private function fail(Request $request, ListingReport $report, string $message): RedirectResponse
    {
        return to_route('admin.reports.show', ['report' => $report, ...$this->listParams($request)])
            ->withErrors(['review' => $message]);
    }

    private function filterValidator(Request $request): \Illuminate\Validation\Validator
    {
        return Validator::make($request->query(), [
            'query' => ['nullable', 'string', 'max:250'],
            'state' => ['nullable', Rule::enum(ReportState::class)],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);
    }

    private function listParams(Request $request): array
    {
        $validator = $this->filterValidator($request);

        return $validator->fails() ? [] : $validator->validated();
    }
}
