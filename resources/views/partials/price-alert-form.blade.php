{{--
    The price alert fields, shared by the "New price alert" page and the dialog on a listing page.
    Needs: $item (with its variants). Optional: $edition and $maxPrice to start from (the listing's),
    and $idPrefix so the ids don't clash with other forms on the same page.
--}}
@php
    $idPrefix ??= 'alert';
    $editions = $item->variants
        ->pluck('edition')
        ->unique()
        ->sortBy(fn($edition) => $edition->value === 'normal' ? 0 : 1);
    $selectedEdition = old('edition', isset($edition) ? $edition?->value : null);
    // Items without a float range (stickers, cases...) have no wear and no pattern either.
    $hasFloat = $item->min_float !== null;
    $field = fn(string $name) => $idPrefix . '-' . str_replace('_', '-', $name);
    $invalid = fn(string $name) => $errors->has($name) ? 'border-destructive' : '';
@endphp

<input name="item_id" type="hidden" value="{{ $item->id }}">

<div class="flex flex-col gap-4">
    <div class="flex flex-col gap-2">
        <label class="text-sm font-medium" for="{{ $field('max_price') }}">Notify me at this price or less
            (credits)</label>
        <input class="input {{ $invalid('max_price') }} w-full" id="{{ $field('max_price') }}" name="max_price"
            type="number" step="0.01" min="0.01" max="9999999999.99" required
            value="{{ old('max_price', isset($maxPrice) ? $maxPrice : '') }}">
        @error('max_price')
            <x-alert type="error" class="p-2 text-sm">{{ $message }}</x-alert>
        @enderror
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div class="flex flex-col gap-2">
            <label class="text-sm font-medium" for="{{ $field('edition') }}">Edition</label>
            <select class="input {{ $invalid('edition') }} w-full" id="{{ $field('edition') }}" name="edition">
                <option value="">Any edition</option>
                @foreach ($editions as $option)
                    <option value="{{ $option->value }}" @selected($selectedEdition === $option->value)>{{ $option->label() }}
                    </option>
                @endforeach
            </select>
            @error('edition')
                <x-alert type="error" class="p-2 text-sm">{{ $message }}</x-alert>
            @enderror
        </div>

        <div class="flex flex-col gap-2">
            <label class="text-sm font-medium" for="{{ $field('kind') }}">Listing type</label>
            <select class="input {{ $invalid('kind') }} w-full" id="{{ $field('kind') }}" name="kind">
                <option value="">Buy now or auction</option>
                <option value="fixed_price" @selected(old('kind') === 'fixed_price')>Buy now only</option>
                <option value="auction" @selected(old('kind') === 'auction')>Auctions only</option>
            </select>
            @error('kind')
                <x-alert type="error" class="p-2 text-sm">{{ $message }}</x-alert>
            @enderror
        </div>
    </div>

    @if ($hasFloat)
        <div class="grid gap-4 sm:grid-cols-2">
            @foreach (['min_float' => ['Lowest float', $item->min_float], 'max_float' => ['Highest float', $item->max_float]] as $name => [$label, $placeholder])
                <div class="flex flex-col gap-2">
                    <label class="text-sm font-medium" for="{{ $field($name) }}">{{ $label }}</label>
                    <input class="input {{ $invalid($name) }} w-full" id="{{ $field($name) }}"
                        name="{{ $name }}" type="number" step="any" min="0" max="1"
                        placeholder="{{ $placeholder }}" value="{{ old($name) }}">
                    @error($name)
                        <x-alert type="error" class="p-2 text-sm">{{ $message }}</x-alert>
                    @enderror
                </div>
            @endforeach
        </div>

        <div class="flex flex-col gap-2">
            <label class="text-sm font-medium" for="{{ $field('pattern_seed') }}">Pattern seed</label>
            <input class="input {{ $invalid('pattern_seed') }} w-full" id="{{ $field('pattern_seed') }}"
                name="pattern_seed" type="number" step="1" min="0" max="1000"
                placeholder="Any pattern" value="{{ old('pattern_seed') }}">
            @error('pattern_seed')
                <x-alert type="error" class="p-2 text-sm">{{ $message }}</x-alert>
            @enderror
        </div>
    @endif

    <p class="text-foreground-muted text-sm">Leave a field empty to accept any value. You'll get a notification
        when a matching listing goes on sale or drops to your price.</p>
</div>
