<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function __invoke(Request $request): View
    {
        $instances = $request->user()->instances()
            // Sold copies remain under the seller's ID for history, but are unavailable.
            ->where('available', true)
            ->with([
                'activeListing',
                'latestDraft',
                'currentSnapshot.attachments.variant.item.category',
                'variant.item.rarity',
                'variant.item.category.parent',
                'listings' => fn ($query) => $query->whereNull('listing.deleted_at')
                    ->orderByDesc('listing.id')
                    ->limit(1),
            ])
            ->orderByDesc('id')
            ->paginate(12);

        abort_if($instances->currentPage() > $instances->lastPage(), 404);

        return view('pages.inventory', compact('instances'));
    }
}
