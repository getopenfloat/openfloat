@use('App\Enums\ListingState')
@php
    $listParams = $listings->onFirstPage() ? $filters : [...$filters, 'page' => $listings->currentPage()];
@endphp

<x-admin.table-extended title="Listings" :paginator="$listings" :columns="['Listing', 'Seller', 'Sale', 'Price', 'Deadline', 'Actions']" empty="No listings found.">
    <x-slot:colgroup>
        <colgroup>
            <col class="w-64">
            <col class="w-32">
            <col class="w-36">
            <col class="w-28">
            <col class="w-32">
            <col class="w-64">
        </colgroup>
    </x-slot:colgroup>

    @foreach ($listings as $listing)
        @php
            $params = ['listing' => $listing, ...$listParams];
            $variant = $listing->snapshot->instance->variant;
            $image = $variant->image ?: $variant->item->image;
            $active = $listing->state === ListingState::Active && !$listing->deleted_at;
            $price = $listing->currentPrice();
        @endphp
        <x-admin.table-compact.row>
            <x-admin.table-compact.cell>
                <div class="flex items-center gap-2">
                    @if ($image)
                        <img class="size-12 shrink-0 object-contain" src="{{ $image }}" alt=""
                            loading="lazy">
                    @endif
                    <div class="min-w-0 break-words">
                        <div class="font-medium">
                            {{ $listing->displayTitle() }}
                        </div>
                        @if ($listing->state !== ListingState::Draft && !$listing->deleted_at)
                            <a class="text-primary underline" href="{{ route('listings.show', $listing) }}"
                                aria-label="View public listing {{ $listing->id }}">#{{ $listing->id }}</a>
                        @else
                            <a class="text-primary underline" href="{{ route('admin.listings.show', $listing) }}"
                                aria-label="Inspect listing {{ $listing->id }}">#{{ $listing->id }}</a>
                        @endif
                    </div>
                </div>
            </x-admin.table-compact.cell>
            <x-admin.table-compact.cell
                class="break-words">{{ $listing->seller->display_name }}</x-admin.table-compact.cell>
            <x-admin.table-compact.cell>
                {{ $listing->kind->label() }}
                <div class="text-foreground-muted text-xs">
                    {{ $active && $listing->deadline?->isPast() ? 'Awaiting settlement' : ucfirst($listing->state->value) }}
                    @if ($listing->deleted_at)
                        · Deleted
                    @endif
                </div>
            </x-admin.table-compact.cell>
            <x-admin.table-compact.cell>
                @if ($price !== null)
                    <x-credit :amount="$price" class="max-w-full flex-wrap break-all" />
                @else
                    —
                @endif
            </x-admin.table-compact.cell>
            <x-admin.table-compact.cell>{{ $listing->deadline?->format('j M Y H:i') ?? '—' }}</x-admin.table-compact.cell>
            <x-admin.table-compact.cell>
                <div class="flex items-center justify-end gap-2">
                    <a class="btn btn-secondary btn-sm whitespace-nowrap"
                        href="{{ route('admin.listings.show', $params) }}"
                        aria-label="Inspect listing {{ $listing->id }}">Inspect</a>
                    @if ($active)
                        <form method="POST" action="{{ route('admin.listings.stop', $params) }}">
                            @csrf
                            <button type="button"
                                class="btn btn-sm bg-destructive text-destructive-foreground whitespace-nowrap"
                                data-open-dialog="stop-{{ $listing->id }}">Stop listing</button>
                            <x-confirm-dialog :id="'stop-' . $listing->id" :title="'Stop listing #' . $listing->id . '?'" confirm="Stop listing"
                                :action="route('admin.listings.stop', $params)" reason>
                                This immediately stops trading on {{ $listing->displayTitle() }} and releases any
                                reserved bid
                                credit.
                            </x-confirm-dialog>
                        </form>
                    @else
                        <button type="button" class="btn btn-secondary btn-sm whitespace-nowrap" disabled>Stop
                            listing</button>
                    @endif
                </div>
            </x-admin.table-compact.cell>
        </x-admin.table-compact.row>
    @endforeach
</x-admin.table-extended>
