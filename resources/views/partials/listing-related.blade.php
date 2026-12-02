@use('App\Enums\SpecialVariant')

@php
    $item = $listing->snapshot->instance->variant->item;
    $collection = $item->collection;
    $sameCollection = $collection?->items()->whereKeyNot($item->id)->with('rarity')->orderBy('name')->get();
@endphp

<div class="grid items-start gap-5 lg:grid-cols-2">
    @if ($item->contents->isNotEmpty())
        <x-panel title="Contains ({{ $item->contents->count() }})" class="lg:col-span-2">
            <ul class="grid grid-cols-3 gap-4 sm:grid-cols-4 md:grid-cols-6">
                @foreach ($item->contents as $content)
                    <li>
                        <x-item-tile :item="$content->item" :variant="$content" :caption="$content->edition === SpecialVariant::Normal ? null : $content->edition->label()" />
                    </li>
                @endforeach
            </ul>
        </x-panel>
    @endif

    @if ($item->keys->isNotEmpty())
        <x-panel title="Keys that open it">
            <ul class="grid grid-cols-3 gap-4">
                @foreach ($item->keys as $key)
                    <li>
                        <x-item-tile :item="$key" />
                    </li>
                @endforeach
            </ul>
        </x-panel>
    @endif

    @if ($item->containers->isNotEmpty())
        <x-panel title="Opens">
            <ul class="grid grid-cols-3 gap-4">
                @foreach ($item->containers as $opens)
                    <li>
                        <x-item-tile :item="$opens" />
                    </li>
                @endforeach
            </ul>
        </x-panel>
    @endif

    @if ($item->enclosedSticker)
        <x-panel title="Enclosed sticker">
            <x-item-tile class="w-32" :item="$item->enclosedSticker" />
        </x-panel>
    @endif

    @if ($sameCollection?->isNotEmpty())
        <x-panel title="More from {{ $collection->name }}" class="lg:col-span-2">
            <ul class="grid grid-cols-3 gap-4 sm:grid-cols-4 md:grid-cols-6">
                @foreach ($sameCollection as $other)
                    <li>
                        <x-item-tile :item="$other" />
                    </li>
                @endforeach
            </ul>
        </x-panel>
    @endif
</div>
