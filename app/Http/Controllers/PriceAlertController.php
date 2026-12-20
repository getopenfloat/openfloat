<?php

namespace App\Http\Controllers;

use App\Enums\ListingKind;
use App\Enums\SpecialVariant;
use App\Models\Item;
use App\Models\User;
use App\Support\Format;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

// Price alerts: "notify me when this item is on sale for at most X". The database does the matching and the
// notifying (price_alert_matches() and the listing_price_alert trigger in schema.sql).
class PriceAlertController extends Controller
{
    public function index(Request $request): View
    {
        $alerts = $request->user()->priceAlerts()->with('item.rarity')
            ->orderByDesc('created_at')->orderByDesc('id')->get();

        // What is on sale right now for each alert: the 3 cheapest and how many there are in total.
        $matches = [];
        foreach ($alerts as $alert) {
            $matches[$alert->id] = [
                'count' => $alert->matchingListings()->count(),
                'cheapest' => $alert->matchingListings()->with('snapshot')->limit(3)->get(),
            ];
        }

        return view('pages.price-alerts', compact('alerts', 'matches'));
    }

    // Step 1 without ?item: search the catalogue for the skin. Step 2 with ?item: the alert form.
    public function create(Request $request): View
    {
        Gate::authorize('activeAccount', User::class);

        $filters = $request->validate([
            'query' => ['nullable', 'string', 'max:100'],
        ]);
        $item = Item::with(['variants', 'rarity'])->find($request->integer('item'));
        $query = trim($filters['query'] ?? '');
        $items = $item === null
            ? Item::query()->with('rarity')
                ->when($query !== '', fn ($builder) => $builder->where('name', 'ilike', Format::likePattern($query)))
                ->orderBy('name')->orderBy('id')->paginate(24)->withQueryString()
            : null;

        if ($items !== null) {
            abort_if($items->currentPage() > $items->lastPage(), 404);
        }

        return view('pages.price-alert-new', compact('item', 'query', 'items'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('activeAccount', User::class);
        $itemId = $request->integer('item_id');
        $item = Item::find($itemId);
        // Errors go back to the full form for this item (also when the form was sent from the listing page dialog).
        $form = route('price-alerts.create', $item ? ['item' => $item->id] : []);

        $hasFloat = $item?->min_float !== null && $item?->max_float !== null;
        $minBound = $hasFloat ? (float) $item->min_float : 0.0;
        $maxBound = $hasFloat ? (float) $item->max_float : 1.0;

        $floatRules = $item && ! $hasFloat
            ? ['prohibited', 'nullable', 'numeric']
            : ['nullable', 'numeric', "between:{$minBound},{$maxBound}"];

        $messages = [
            'edition.exists' => 'This item does not come in that edition.',
            'min_float.prohibited' => 'This item does not have a float value.',
            'max_float.prohibited' => 'This item does not have a float value.',
        ];
        if ($hasFloat) {
            $messages['min_float.between'] = "The lowest float for this item must be between {$minBound} and {$maxBound}.";
            $messages['max_float.between'] = "The highest float for this item must be between {$minBound} and {$maxBound}.";
        }

        try {
            $data = $request->validate([
                'item_id' => ['required', 'integer', 'exists:item,id'],
                'edition' => ['nullable', Rule::enum(SpecialVariant::class),
                    Rule::exists('item_variant', 'edition')->where('item_id', $itemId)],
                'kind' => ['nullable', Rule::enum(ListingKind::class)],
                'max_price' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999.99'],
                'min_float' => $floatRules,
                'max_float' => [...$floatRules, function (string $attribute, mixed $value, Closure $fail) use ($request) {
                    if (is_numeric($request->input('min_float')) && (float) $value < (float) $request->input('min_float')) {
                        $fail('The highest float must be at least the lowest float.');
                    }
                }],
                'pattern_seed' => ['nullable', 'integer', 'between:0,1000'],
            ], $messages);
        } catch (ValidationException $e) {
            throw $e->redirectTo($form);
        }

        try {
            DB::transaction(fn () => DB::select('SELECT create_price_alert(?, ?, ?, ?, ?, ?, ?, ?)', [
                $request->user()->id,
                $data['item_id'],
                $data['edition'] ?? null,
                $data['kind'] ?? null,
                $data['max_price'],
                $hasFloat ? ($data['min_float'] ?? null) : null,
                $hasFloat ? ($data['max_float'] ?? null) : null,
                $data['pattern_seed'] ?? null,
            ]));
        } catch (QueryException $e) {
            return redirect($form)->withErrors(['alert' => $this->databaseRule($e)])->withInput();
        }

        $name = $item->name;
        $price = Format::credit($data['max_price']);

        return redirect()->route('price-alerts.index')
            ->with('success', "Price alert saved. We'll notify you when {$name} is on sale for {$price} credits or less.");
    }

    public function destroy(Request $request, string $alert): RedirectResponse
    {
        // Only your own alerts: someone else's id is a 404.
        $request->user()->priceAlerts()->findOrFail($alert)->delete();

        return redirect()->route('price-alerts.index')->with('success', 'Price alert deleted.');
    }
}
