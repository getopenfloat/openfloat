<?php

namespace App\Http\Controllers;

use App\Support\Format;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function __invoke(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $instances = $request->user()->inventory()
            ->when($search !== '', fn ($query) => $query->whereRelation(
                'currentSnapshot', 'observed_name', 'ilike', Format::likePattern($search)
            ))
            ->with([
                'inventoryListing.snapshot.instance',
                'acquiredPurchase.listing.seller',
                'currentSnapshot',
                'variant.item.rarity',
                'variant.item.category.parent',
            ])
            ->paginate(24)->withQueryString();

        abort_if($instances->currentPage() > $instances->lastPage(), 404);

        return view('pages.inventory', compact('instances', 'search'));
    }
}
