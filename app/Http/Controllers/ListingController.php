<?php

namespace App\Http\Controllers;

use App\Enums\ListingState;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ListingController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', '');
        if (! in_array($status, [ListingState::Draft->value, ListingState::Active->value], true)) {
            $status = '';
        }

        $listings = $request->user()->listings()->whereNull('listing.deleted_at')
            ->when($status, fn ($query) => $query->where('listing.state', $status))
            ->with(Listing::ITEM_RELATIONS)
            ->orderByDesc('listing.id')
            ->paginate(12)->withQueryString();

        abort_if($listings->currentPage() > $listings->lastPage(), 404);

        return view('pages.my-listings', compact('listings', 'status'));
    }

    public function __invoke(Listing $listing): View
    {
        abort_if($listing->state === ListingState::Draft || $listing->deleted_at !== null, 404);

        $listing->load([
            'seller',
            'leadingBid',
            'purchase.buyer',
            ...Listing::ITEM_RELATIONS,
        ])->loadCount(['bids', 'followers']);

        return view('pages.listing', compact('listing'));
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
        try {
            DB::transaction(function () use ($request, $listing) {
                $sale = $this->ownedActiveListings($request)->lockForUpdate()->findOrFail($listing);
                Gate::authorize('update', $sale);
                $data = $request->validate([
                    'title' => ['required', 'string', 'max:250'],
                    'description' => ['nullable', 'string'],
                    'price' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999.99'],
                    'kind' => ['prohibited'],
                    'deadline' => ['prohibited'],
                ]);
                $sale->update([
                    'title' => $data['title'],
                    'description' => $data['description'] ?? '',
                    'price' => $data['price'],
                ]);
            });
        } catch (QueryException $exception) {
            if (($exception->errorInfo[0] ?? null) !== 'P0001') {
                throw $exception;
            }
            throw ValidationException::withMessages([
                'listing' => 'This listing can no longer be edited. Return to the listing to check its current status.',
            ]);
        }

        return redirect()->route('listings.show', $listing)->withSuccess('Listing saved.');
    }

    public function withdraw(Request $request, int $listing): RedirectResponse
    {
        DB::transaction(function () use ($request, $listing) {
            $sale = $this->ownedActiveListings($request)->lockForUpdate()->findOrFail($listing);

            Gate::authorize('withdraw', $sale);

            DB::select('SELECT delete_listing(?, ?)', [$request->user()->id, $sale->id]);
        });

        return redirect()->route('listings.index')
            ->withSuccess('Listing withdrawn. The item is still in your inventory.');
    }

    private function ownedActiveListings(Request $request): HasManyThrough
    {
        Gate::authorize('activeAccount', User::class);

        return $request->user()->listings()->where('listing.state', ListingState::Active)
            ->whereNull('listing.deleted_at');
    }
}
