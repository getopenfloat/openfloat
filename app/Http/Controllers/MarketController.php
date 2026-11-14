<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MarketController extends Controller
{
    public function __invoke(Request $request): View|JsonResponse
    {
        // Adapted from https://laravel.com/docs/12.x/pagination#cursor-pagination
        $listings = Listing::activeForMarket()
            ->select('listing.*', 'published_at as published_order')
            ->with([
                'leadingBid',
                'snapshot.instance.variant.item.rarity',
                'snapshot.instance.variant.item.category.parent',
                'snapshot.attachments.variant.item.category',
            ])
            ->withCount(['bids', 'followers'])
            // Preserve timestamp precision in cursors by avoiding the published_at datetime cast.
            ->orderByDesc('published_order')
            ->orderByDesc('id')
            ->cursorPaginate(16)
            ->withQueryString();

        if ($request->expectsJson()) {
            return response()->json([
                'html' => view('partials.market-listings', compact('listings'))->render(),
                'next_page_url' => $listings->nextPageUrl(),
            ]);
        }

        return view('pages.market', compact('listings'));
    }
}
