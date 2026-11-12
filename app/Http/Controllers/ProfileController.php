<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\SellerRating;
use App\Models\User;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(User $user): View
    {
        $listings = Listing::activeForMarket()
            ->whereHas('seller', fn ($query) => $query->where('user_account.id', $user->id))
            ->with([
                'leadingBid',
                'snapshot.instance.variant.item.rarity',
                'snapshot.instance.variant.item.category.parent',
                'snapshot.attachments.variant.item.category',
            ])
            ->withCount(['bids', 'followers'])
            ->orderByDesc('published_at')->orderByDesc('id')
            ->paginate(12, ['*'], 'listings_page')->withQueryString();

        $ratingsQuery = SellerRating::query()
            ->whereHas('purchase.listing.seller', fn ($query) => $query->where('user_account.id', $user->id));

        $averageRating = (clone $ratingsQuery)->avg('score');
        $ratings = $ratingsQuery->with('purchase.buyer')
            ->orderByDesc('created_at')->orderByDesc('purchase_id')
            ->paginate(10, ['*'], 'ratings_page')->withQueryString();
        $ratingCount = $ratings->total();

        return view('pages.profile', compact('user', 'listings', 'ratings', 'ratingCount', 'averageRating'));
    }
}
