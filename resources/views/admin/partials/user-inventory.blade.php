@use('App\Enums\ListingKind')
@use('App\Enums\SpecialVariant')

<x-admin.table-extended title="Inventory" :paginator="$instances" :columns="['Item', 'Condition', 'Listing status']" empty="This inventory is empty.">
    <x-slot:colgroup>
        <colgroup>
            <col class="w-64">
            <col class="w-40">
            <col class="w-40">
        </colgroup>
    </x-slot:colgroup>

    @foreach ($instances as $instance)
        @php
            $variant = $instance->variant;
            $name = $instance->currentSnapshot?->observed_name ?? $variant->item->name;
            $image = $variant->image ?: $variant->item->image;
            $listing = $instance->inventoryListing;
        @endphp
        <x-admin.table-compact.row>
            <x-admin.table-compact.cell>
                <div class="flex items-center gap-3">
                    @if ($image)
                        <img class="size-12 shrink-0 object-contain" src="{{ \App\Support\Thumbnail::url($image) }}"
                            alt="" loading="lazy" width="48" height="48">
                    @endif
                    <div class="wrap-anywhere min-w-0">
                        <div class="font-medium">{{ $name }}</div>
                        <div class="text-foreground-muted text-xs">
                            @if ($variant->edition !== SpecialVariant::Normal)
                                {{ $variant->edition->label() }} ·
                            @endif
                            Instance #{{ $instance->id }}
                        </div>
                    </div>
                </div>
            </x-admin.table-compact.cell>
            <x-admin.table-compact.cell>
                @if ($instance->float_value !== null)
                    <div>{{ $instance->exterior()->label() }}</div>
                    <div class="text-foreground-muted text-xs">Float {{ $instance->float_value }}</div>
                @endif
                @if ($instance->pattern_seed !== null)
                    <div class="text-foreground-muted text-xs">Seed {{ $instance->pattern_seed }}</div>
                @elseif ($instance->float_value === null)
                    —
                @endif
            </x-admin.table-compact.cell>
            <x-admin.table-compact.cell>
                <div>{{ $listing ? ucfirst($listing->state->value) : 'Not listed' }}</div>
                @if ($listing)
                    <div class="text-foreground-muted text-xs">
                        {{ $listing->kind->label() }}
                        @if ($listing->price !== null)
                            ·
                            {{ $listing->kind === ListingKind::Auction ? 'Starting bid ' : '' }}{{ $listing->price }}
                            credits
                        @endif
                    </div>
                @endif
            </x-admin.table-compact.cell>
        </x-admin.table-compact.row>
    @endforeach
</x-admin.table-extended>
