<?php

namespace App\Http\Controllers;

use App\Enums\AccountState;
use App\Models\ItemVariant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class NewItemController extends Controller
{
    public function create(Request $request): View
    {
        $query = trim((string) $request->query('query', ''));

        $variants = ItemVariant::query()
            ->select('item_variant.*')
            ->join('item', 'item.id', '=', 'item_variant.item_id')
            ->when($query !== '', fn ($builder) => $builder->where('item.name', 'ILIKE', '%'.$query.'%'))
            ->with('item')
            ->orderBy('item.name')
            ->orderBy('item_variant.id')
            ->paginate(24)
            ->withQueryString();

        return view('pages.new-item', compact('variants', 'query'));
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->state === AccountState::Active, 403);

        $data = $request->validate([
            'variant_id' => ['required', 'integer', 'exists:item_variant,id'],
        ]);

        // Generates the float and pattern seed (TRAN12).
        DB::select('SELECT create_local_item(?, ?)', [$request->user()->id, $data['variant_id']]);

        $name = ItemVariant::with('item')->find($data['variant_id'])->item->name;

        return redirect()->route('inventory')->with('success', $name.' was added to your inventory.');
    }
}
