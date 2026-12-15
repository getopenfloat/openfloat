<?php

namespace App\Http\Controllers;

use App\Enums\ListingState;
use App\Models\Listing;
use App\Models\User;
use App\Support\Format;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ListingController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'active');
        if (! in_array($status, ['active', 'draft', 'ended'], true)) {
            $status = 'active';
        }
        $states = match ($status) {
            'active' => [ListingState::Active],
            'draft' => [ListingState::Draft],
            'ended' => [ListingState::Ended, ListingState::Stopped],
        };
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($filters['search'] ?? '');

        $listings = $request->user()->listings()->whereNull('listing.deleted_at')
            ->whereIn('listing.state', $states)
            ->when($search !== '', fn ($query) => $query->whereRelation(
                'snapshot', 'observed_name', 'ilike', Format::likePattern($search)
            ))
            ->with(['leadingBid', ...Listing::ITEM_RELATIONS])
            ->withCount('bids')
            ->orderByDesc('listing.id')
            ->paginate(20)->withQueryString();

        abort_if($listings->currentPage() > $listings->lastPage(), 404);

        return view('pages.my-listings', compact('listings', 'status', 'search'));
    }

    public function show(Listing $listing): View
    {
        Gate::authorize('view', $listing);

        $listing->load(Listing::DETAIL_RELATIONS)->loadCount(['bids', 'followers']);

        return view('pages.listing', ['listing' => $listing, ...self::detailsData($listing)]);
    }

    public static function detailsData(Listing $listing): array
    {
        $user = auth()->user();
        $item = $listing->snapshot->instance->variant->item;
        // Credit and bid limit are only shown in the trade forms.
        $canTrade = $user && $listing->isOpen() && ! $listing->isOwnedBy($user->id);

        return [
            'sales' => $listing->recentSales(),
            'similar' => $listing->similar(),
            'sellerRating' => $listing->seller->sellerRating(),
            'topBids' => $listing->isAuction() ? $listing->topBids() : collect(),
            'sameCollection' => $item->collection?->items()->whereKeyNot($item->id)->with('rarity')->orderBy('name')->get(),
            'availableCredit' => $canTrade ? $user->credit()['available'] : null,
            'bidLimit' => $canTrade && $listing->isAuction() ? $listing->automaticBidLimit($user->id) : null,
        ];
    }

    public function edit(Request $request, int $listing): View
    {
        $listing = $this->ownedActiveListings($request)->findOrFail($listing);
        Gate::authorize('update', $listing);
        $listing->load(Listing::ITEM_RELATIONS);

        return view('pages.listing-edit', compact('listing'));
    }

    public function update(Request $request, int $listing): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:250'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999.99'],
            'kind' => ['prohibited'],
            'deadline' => ['prohibited'],
        ]);

        try {
            DB::transaction(function () use ($request, $listing, $data) {
                $sale = $this->ownedActiveListings($request)->lockForUpdate()->findOrFail($listing);
                Gate::authorize('update', $sale);
                $sale->update([
                    'title' => $data['title'],
                    'description' => $data['description'] ?? '',
                    'price' => $data['price'],
                ]);
            });
        } catch (QueryException $e) {
            return back()->withErrors(['listing' => $this->databaseRule($e)])->withInput();
        }

        return redirect()->route('listings.show', $listing)->withSuccess('Listing saved.');
    }

    public function withdraw(Request $request, int $listing): RedirectResponse
    {
        try {
            DB::transaction(function () use ($request, $listing) {
                $sale = $this->ownedActiveListings($request)->lockForUpdate()->findOrFail($listing);

                Gate::authorize('withdraw', $sale);

                DB::select('SELECT delete_listing(?, ?)', [$request->user()->id, $sale->id]);
            });
        } catch (QueryException $e) {
            return redirect()->route('listings.show', $listing)->withErrors(['listing' => $this->databaseRule($e)]);
        }

        return redirect()->route('listings.index')
            ->withSuccess('Listing withdrawn. The item is still in your inventory.');
    }

    // The user's own active listings. Ids are looked up through this instead of route model binding,
    // so someone else's listing is a 404 and does not reveal that it exists.
    private function ownedActiveListings(Request $request): HasManyThrough
    {
        Gate::authorize('activeAccount', User::class);

        return $request->user()->listings()->where('listing.state', ListingState::Active)
            ->whereNull('listing.deleted_at');
    }
}
