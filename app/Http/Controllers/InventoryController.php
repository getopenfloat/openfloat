<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function __invoke(Request $request): View
    {
        $instances = $request->user()->inventory()
            ->with([
                'inventoryListing.snapshot.instance',
                'acquiredPurchase.listing.seller',
                'currentSnapshot.attachments.variant.item.category',
                'variant.item.rarity',
                'variant.item.category.parent',
            ])
            ->paginate(12);

        abort_if($instances->currentPage() > $instances->lastPage(), 404);

        return view('pages.inventory', compact('instances'));
    }
}
