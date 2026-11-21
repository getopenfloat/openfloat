<?php

namespace App\Http\Controllers;

use App\Enums\AccountState;
use App\Models\Listing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PurchaseController extends Controller
{
    public function index(Request $request): View
    {
        $purchases = $request->user()->purchases()->with([
            'rating',
            'listing' => ['seller', ...Listing::ITEM_RELATIONS],
        ])->orderByDesc('created_at')->orderByDesc('id')->paginate(12);

        abort_if($purchases->currentPage() > $purchases->lastPage(), 404);

        return view('pages.purchases', compact('purchases'));
    }

    public function rate(Request $request, int $purchase): View
    {
        abort_unless($request->user()->state === AccountState::Active, 403);
        $purchase = $request->user()->purchases()->findOrFail($purchase);
        abort_if($purchase->rating()->exists(), 403, 'This purchase has already been rated.');
        $purchase->load([
            'listing' => ['seller', ...Listing::ITEM_RELATIONS],
        ]);

        return view('pages.purchase-rating', compact('purchase'));
    }

    public function storeRating(Request $request, int $purchase): RedirectResponse
    {
        abort_unless($request->user()->state === AccountState::Active, 403);
        DB::transaction(function () use ($request, $purchase) {
            $purchase = $request->user()->purchases()->lockForUpdate()->findOrFail($purchase);
            abort_if($purchase->rating()->exists(), 403, 'This purchase has already been rated.');
            $data = $request->validate([
                'score' => ['required', 'integer', 'between:1,5'],
                'comment' => ['nullable', 'string'],
            ]);
            $purchase->rating()->create($data);
        });

        return redirect()->route('purchases.index')->withSuccess('Your seller rating has been saved.');
    }
}
