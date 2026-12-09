<?php

namespace App\Http\Controllers;

use App\Enums\ListingKind;
use App\Enums\ListingState;
use App\Models\ItemInstance;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ListingDraftController extends Controller
{
    public function create(Request $request, int $instance): View
    {
        return $this->form($this->ownedItem($request, $instance));
    }

    public function store(Request $request, int $instance): RedirectResponse
    {
        $item = $this->ownedItem($request, $instance);
        $data = $this->validatedDraft($request);

        try {
            $draft = DB::selectOne('SELECT create_listing_draft(?, ?, ?, ?, ?, ?, ?) AS id', [
                $request->user()->id,
                $item->id,
                $data['kind'],
                $data['title'],
                $data['price'],
                $data['deadline'],
                $data['description'],
            ]);
        } catch (QueryException $exception) {
            if (($exception->errorInfo[0] ?? null) !== 'P0001') {
                throw $exception;
            }

            throw ValidationException::withMessages([
                'draft' => 'This item can no longer be used for a draft. Return to your inventory and try again.',
            ]);
        }

        return redirect()->route('listing-drafts.edit', $draft->id)
            ->withSuccess('Listing draft saved. It has not been published.');
    }

    public function edit(Request $request, int $listing): View
    {
        $draft = $this->ownedDrafts($request)->findOrFail($listing);
        Gate::authorize('updateDraft', $draft);

        return $this->form($draft->snapshot->instance, $draft);
    }

    public function update(Request $request, int $listing): RedirectResponse
    {
        $publish = $request->input('action') === 'publish';
        $data = $this->validatedDraft($request);

        try {
            DB::transaction(function () use ($request, $listing, $publish, $data) {
                $draft = $this->ownedDrafts($request)->lockForUpdate()->findOrFail($listing);
                Gate::authorize($publish ? 'publish' : 'updateDraft', $draft);
                $draft->update($data);

                if ($publish) {
                    DB::select('SELECT publish_listing(?, ?)', [$request->user()->id, $draft->id]);
                }
            });
        } catch (QueryException $exception) {
            if (! $publish || ($exception->errorInfo[0] ?? null) !== 'P0001') {
                throw $exception;
            }

            throw ValidationException::withMessages([
                'draft' => 'This draft cannot be published. Check your inventory: the item may already be listed or unavailable. If its details changed, create a new draft.',
            ]);
        }

        if ($publish) {
            return redirect()->route('listings.show', $listing)->withSuccess('Listing published.');
        }

        return redirect()->route('listing-drafts.edit', $listing)
            ->withSuccess('Listing draft saved. It has not been published.');
    }

    public function destroy(Request $request, int $listing): RedirectResponse
    {
        DB::transaction(function () use ($request, $listing) {
            $draft = $this->ownedDrafts($request)->lockForUpdate()->findOrFail($listing);
            Gate::authorize('deleteDraft', $draft);
            DB::select('SELECT delete_listing(?, ?)', [$request->user()->id, $draft->id]);
        });

        return redirect()->route('inventory')->withSuccess('Draft deleted.');
    }

    private function ownedItem(Request $request, int $instance): ItemInstance
    {
        Gate::authorize('activeAccount', User::class);

        $item = $request->user()->instances()->findOrFail($instance);
        Gate::authorize('createDraft', $item);

        return $item;
    }

    private function ownedDrafts(Request $request): HasManyThrough
    {
        Gate::authorize('activeAccount', User::class);

        return $request->user()->listings()
            ->where('listing.state', ListingState::Draft)
            ->whereNull('listing.deleted_at');
    }

    private function validatedDraft(Request $request): array
    {
        $data = $request->validate([
            'kind' => ['required', Rule::enum(ListingKind::class)],
            'title' => ['required', 'string', 'max:250'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999.99'],
            'deadline' => ['exclude_unless:kind,auction', 'required', 'date_format:Y-m-d\TH:i', 'after:now'],
        ]);

        if (! isset($data['description'])) {
            $data['description'] = '';
        }
        $data['deadline'] = isset($data['deadline'])
            ? Carbon::parse($data['deadline'], config('app.timezone'))->toIso8601String()
            : null;

        return $data;
    }

    private function form(ItemInstance $instance, ?Listing $draft = null): View
    {
        $instance->load(['variant.item.rarity', 'variant.item.category.parent']);
        $snapshot = $draft?->snapshot ?? $instance->currentSnapshot;
        $snapshot->load('attachments.variant.item.category');
        $referencePrice = Listing::activeForMarket()->where('kind', ListingKind::FixedPrice)
            ->whereHas('snapshot.instance', fn ($query) => $query->where('variant_id', $instance->variant_id)
                ->whereRaw('get_exterior_from_float(float_value) IS NOT DISTINCT FROM ?', [$instance->exterior()?->value]))
            ->min('price');

        return view('pages.listing-draft', compact('instance', 'draft', 'snapshot', 'referencePrice'));
    }
}
