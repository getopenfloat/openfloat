<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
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
        Gate::authorize('activeAccount', User::class);
        $purchase = $request->user()->purchases()->findOrFail($purchase);
        Gate::authorize('rate', $purchase);
        $purchase->load([
            'listing' => ['seller', ...Listing::ITEM_RELATIONS],
        ]);

        return view('pages.purchase-rating', compact('purchase'));
    }

    public function storeRating(Request $request, int $purchase): RedirectResponse
    {
        Gate::authorize('activeAccount', User::class);
        DB::transaction(function () use ($request, $purchase) {
            $purchase = $request->user()->purchases()->lockForUpdate()->findOrFail($purchase);
            Gate::authorize('rate', $purchase);
            $data = $request->validate([
                'score' => ['required', 'integer', 'between:1,5'],
                'comment' => ['nullable', 'string'],
            ]);
            $purchase->rating()->create($data);
        });

        return redirect()->route('purchases.index')->withSuccess('Your seller rating has been saved.');
    }
}
