<?php

namespace App\Http\Controllers;

use App\Models\ItemInstance;
use App\Support\Format;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function __invoke(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($filters['search'] ?? '');

        $instances = $request->user()->inventory()
            ->when($search !== '', fn ($query) => $query->whereRelation(
                'currentSnapshot', 'observed_name', 'ilike', Format::likePattern($search)
            ))
            ->with([
                'inventoryListing.leadingBid',
                'inventoryListing.snapshot.instance',
                'currentSnapshot',
                'variant.item.rarity',
                'variant.item.category.parent',
            ])
            ->paginate(24)->withQueryString();

        abort_if($instances->currentPage() > $instances->lastPage(), 404);

        // "Bought from X" on items bought here.
        ItemInstance::loadAcquiredPurchases($instances->items());
        $steam = $request->user()->steamConnection;

        return view('pages.inventory', compact('instances', 'search', 'steam'));
    }
}
