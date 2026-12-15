<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ListingKind;
use App\Enums\ListingState;
use App\Http\Controllers\Controller;
use App\Models\Listing;
use App\Support\Format;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ListingsController extends Controller
{
    private const DEADLINES = [30 => '<30 min', 60 => '<1 h', 180 => '<3 h', 300 => '<5 h', 1440 => '<1 day', 10080 => '<7 days'];

    private const FILTERS = ['query', 'kind', 'state', 'market', 'ends_in'];

    public function index(Request $request): Response|RedirectResponse
    {
        $input = $request->only(self::FILTERS);

        // validate the filters
        $validator = Validator::make($input, [
            'query' => ['nullable', 'string', 'max:250'],
            'kind' => ['nullable', Rule::enum(ListingKind::class)],
            'state' => ['nullable', Rule::enum(ListingState::class)],
            'ends_in' => ['nullable', Rule::in(array_keys(self::DEADLINES))],
        ]);
        if ($validator->fails()) {
            return $request->ajax()
                ? response(implode("\n", $validator->errors()->all()), 422, ['Content-Type' => 'text/plain'])
                : to_route('admin.listings')->withErrors($validator)->withInput(array_filter($input, 'is_string'));
        }

        $filters = $validator->validated();
        $query = Listing::with(['seller', 'leadingBid', 'snapshot.instance.variant.item']);

        // apply filters
        if (isset($filters['query'])) {
            $search = $filters['query'];
            $query->where(function ($query) use ($search) {
                $query->whereLike('title', Format::likePattern($search));
                if (ctype_digit($search)) {
                    $query->orWhereRaw('listing.id::text = ?', [$search]);
                }
            });
        }
        foreach (['kind', 'state'] as $field) {
            if (isset($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }
        $market = Listing::activeForMarket()->select('id');
        if (isset($filters['market'])) {
            $query->whereIn('listing.id', $market, 'and', $filters['market'] === 'off');
        }
        if (isset($filters['ends_in'])) {
            $query->whereIn('listing.id', $market)->where('kind', ListingKind::Auction)
                ->whereRaw("deadline < clock_timestamp() + ? * interval '1 minute'", [(int) $filters['ends_in']]);
        }
        $listings = $query->orderByDesc('listing.id')->paginate(7)->appends($filters);
        if ($listings->currentPage() > $listings->lastPage()) {
            return to_route('admin.listings', [...$filters, 'page' => $listings->lastPage()]);
        }

        $view = $request->ajax() ? 'admin.partials.listings-table' : 'admin.listings';

        return response()->view($view, ['listings' => $listings, 'filters' => $filters, 'deadlines' => self::DEADLINES])
            ->header('Cache-Control', 'no-cache, no-store');
    }

    public function show(Request $request, Listing $listing): View
    {
        $listing->load(['seller', 'leadingBid', 'purchase.rating', 'snapshot.instance.variant.item', 'moderationActions' => fn ($query) => $query->with('administrator')->latest('id')]);

        return view('admin.inspect-listing', ['listing' => $listing, 'filters' => $this->listParams($request)]);
    }

    public function redact(Request $request, Listing $listing): Response|RedirectResponse
    {
        $reason = $request->post('reason');
        if (! is_string($reason) || trim($reason) === '') {
            return $this->fail($request, $listing, 'redact', 'Enter a moderation reason.');
        }

        // TRAN07. Record the decision only if a description was actually cleared.
        $changed = DB::affectingStatement("
            with redacted as (
                update listing set description = '', redacted_at = clock_timestamp()
                where id = ? and description <> '' returning id
            )
            insert into moderation_action (administrator_id, kind, reason, listing_id)
            select ?, 'redact_listing', ?, id from redacted
        ", [$listing->id, $request->user('admin')->id, $reason]);

        if (! $changed) {
            return $this->fail($request, $listing, 'redact', 'This listing has no description to redact.');
        }

        return to_route('admin.listings.show', ['listing' => $listing, ...$this->listParams($request)])
            ->withSuccess('Listing description redacted.');
    }

    public function redactRating(Request $request, Listing $listing): Response|RedirectResponse
    {
        $reason = $request->post('reason');
        if (! is_string($reason) || trim($reason) === '') {
            return $this->fail($request, $listing, 'redact_rating', 'Enter a moderation reason.');
        }

        $changed = DB::affectingStatement("
            with redacted as (
                update seller_rating set comment = null, redacted_at = clock_timestamp()
                where purchase_id = ? and comment is not null returning purchase_id
            )
            insert into moderation_action (administrator_id, kind, reason, listing_id)
            select ?, 'redact_rating', ?, ? from redacted
        ", [$listing->purchase?->id, $request->user('admin')->id, $reason, $listing->id]);

        if (! $changed) {
            return $this->fail($request, $listing, 'redact_rating', 'This listing has no rating comment to redact.');
        }

        return to_route('admin.listings.show', ['listing' => $listing, ...$this->listParams($request)])
            ->withSuccess('Rating comment redacted.');
    }

    // TRAN09. Stop a listing from being sold. This is a destructive action that cannot be undone, so it requires a reason and an audit entry.
    public function stop(Request $request, Listing $listing): RedirectResponse|Response
    {
        $reason = $request->post('reason');
        if (! is_string($reason) || trim($reason) === '') {
            return $this->fail($request, $listing, 'stop', 'Enter a moderation reason.');
        }

        $changed = DB::affectingStatement("
            with stopped as (
                update listing set state = 'stopped', ended_at = clock_timestamp(), stop_reason = ?
                where id = ? and state = 'active' and deleted_at is null returning id
            )
            insert into moderation_action (administrator_id, kind, reason, listing_id)
            select ?, 'stop_listing', ?, id from stopped
        ", [$reason, $listing->id, $request->user('admin')->id, $reason]);

        if (! $changed) {
            return $this->fail($request, $listing, 'stop', 'Only active listings can be stopped.');
        }

        return to_route('admin.listings.show', ['listing' => $listing, ...$this->listParams($request)])->withSuccess('Listing stopped.');
    }

    // Redirects back to the listing with the error, as action resources never render a page.
    private function fail(Request $request, Listing $listing, string $action, string $message): RedirectResponse
    {
        return to_route('admin.listings.show', ['listing' => $listing, ...$this->listParams($request)])
            ->withErrors([$action => $message]);
    }

    private function listParams(Request $request): array
    {
        return array_filter(Arr::only($request->query(), [...self::FILTERS, 'page']), 'is_string');
    }
}
