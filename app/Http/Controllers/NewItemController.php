<?php

namespace App\Http\Controllers;

use App\Models\ItemVariant;
use App\Models\User;
use App\Support\Format;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class NewItemController extends Controller
{
    public function create(Request $request): View
    {
        Gate::authorize('activeAccount', User::class);

        $filters = $request->validate([
            'query' => ['nullable', 'string', 'max:100'],
        ]);
        $query = trim($filters['query'] ?? '');

        $variants = ItemVariant::query()
            ->select('item_variant.*')
            ->join('item', 'item.id', '=', 'item_variant.item_id')
            ->when($query !== '', fn ($builder) => $builder->where('item.name', 'ilike', Format::likePattern($query)))
            ->with('item.rarity')
            ->orderBy('item.name')
            ->orderBy('item_variant.id')
            ->paginate(24)
            ->withQueryString();

        abort_if($variants->currentPage() > $variants->lastPage(), 404);

        return view('pages.new-item', compact('variants', 'query'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('activeAccount', User::class);

        $data = $request->validate([
            'variant_id' => ['required', 'integer', 'exists:item_variant,id'],
        ]);

        // Generates the float and pattern seed (TRAN12).
        DB::select('SELECT create_local_item(?, ?)', [$request->user()->id, $data['variant_id']]);

        $name = ItemVariant::with('item')->find($data['variant_id'])->item->name;

        return redirect()->route('inventory')->with('success', $name.' was added to your inventory.');
    }
}
