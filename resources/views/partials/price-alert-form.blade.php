{{--
    The price alert fields, shared by the "New price alert" page and the dialog on a listing page.
    Needs: $item (with its variants). Optional: $edition and $maxPrice to start from (the listing's),
    and $idPrefix so the ids don't clash with other forms on the same page.
--}}
@use('App\Enums\Exterior')

@php
    if (!isset($idPrefix)) {
        $idPrefix = 'alert';
    }
    $editions = $item->variants
        ->pluck('edition')
        ->unique()
        ->sortBy(fn($edition) => $edition->value === 'normal' ? 0 : 1);
    $selectedEdition = old('edition', isset($edition) ? $edition?->value : null);
    // Items without a float range (stickers, cases...) have no wear and no pattern either.
    $hasFloat = $item->min_float !== null;
    $minFloat = old('min_float');
    $maxFloat = old('max_float');
    // Only the exteriors this skin comes in (an Asiimov is never Factory New).
    $exteriors = $hasFloat
        ? array_filter(
            Exterior::cases(),
            fn(Exterior $exterior) => $exterior->minFloat() < $item->max_float &&
                $exterior->maxFloat() > $item->min_float,
        )
        : [];
    $field = fn(string $name) => $idPrefix . '-' . str_replace('_', '-', $name);
    $invalid = fn(string $name) => $errors->has($name) ? 'border-destructive' : '';
@endphp

<input name="item_id" type="hidden" value="{{ $item->id }}">

<div class="flex flex-col gap-4">
    <div class="flex flex-col gap-2">
        <label class="text-sm font-medium" for="{{ $field('max_price') }}">Notify me at this price or less
            (credits) <span class="text-destructive" aria-hidden="true">*</span></label>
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
                <option value="fixed_price" @selected(old('kind', 'fixed_price') === 'fixed_price')>Buy now only</option>
                <option value="auction" @selected(old('kind') === 'auction')>Auctions only</option>
            </select>
            @error('kind')
                <x-alert type="error" class="p-2 text-sm">{{ $message }}</x-alert>
            @enderror
        </div>
    </div>

    @if ($hasFloat)
        {{-- Same wear slider as the market filters. The number inputs are what gets submitted;
             the slider and the exterior buttons follow them (resources/js/wear-filter.js). --}}
        <div class="relative">
            <fieldset class="flex flex-col gap-2" data-wear-filter>
                <legend class="mb-2 text-sm font-medium">Float</legend>
                <button class="btn btn-ghost btn-xs absolute right-0 top-0" type="button" data-wear-reset>Any
                    float</button>
                <div class="wear-slider" data-wear-slider
                    style="--min: {{ $minFloat ?? 0 }}; --max: {{ $maxFloat ?? 1 }}">
                    {{-- Only the part of the bar this skin can have is coloured --}}
                    <x-wear-bar class="absolute inset-x-0 top-1/2 -translate-y-1/2" :min="$item->min_float"
                        :max="$item->max_float" />
                    <div class="wear-dim left-0" style="width: calc(var(--min) * 100%)"></div>
                    <div class="wear-dim right-0" style="width: calc((1 - var(--max)) * 100%)"></div>
                    <label class="sr-only" for="{{ $field('min_float_range') }}">Lowest float</label>
                    <input id="{{ $field('min_float_range') }}" class="wear-range" type="range" min="0"
                        max="1" step="0.01" value="{{ $minFloat ?? 0 }}" data-wear-range="min">
                    <label class="sr-only" for="{{ $field('max_float_range') }}">Highest float</label>
                    <input id="{{ $field('max_float_range') }}" class="wear-range" type="range" min="0"
                        max="1" step="0.01" value="{{ $maxFloat ?? 1 }}" data-wear-range="max">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    @foreach (['min_float' => ['Lowest', '0.00', $minFloat, 'min'], 'max_float' => ['Highest', '1.00', $maxFloat, 'max']] as $name => [$label, $placeholder, $value, $end])
                        <label class="text-foreground-muted text-xs">{{ $label }}
                            <input class="input {{ $invalid($name) }} mt-1 w-full text-base" id="{{ $field($name) }}"
                                name="{{ $name }}" type="number" step="any" min="0" max="1"
                                inputmode="decimal" placeholder="{{ $placeholder }}" value="{{ $value }}"
                                data-wear-input="{{ $end }}">
                        </label>
                    @endforeach
                </div>
                <div class="flex gap-1">
                    @foreach ($exteriors as $exterior)
                        @php
                            $presetMin = max($exterior->minFloat(), (float) $item->min_float);
                            $presetMax = min($exterior->maxFloat(), (float) $item->max_float);
                        @endphp
                        <button class="btn btn-xs flex-1" type="button" data-wear-preset
                            data-min="{{ $presetMin }}" data-max="{{ $presetMax }}"
                            title="{{ $exterior->label() }}, {{ $exterior->floatRange() }}"
                            aria-pressed="false">{{ $exterior->shortLabel() }}<span class="sr-only">,
                                {{ $exterior->label() }}</span></button>
                    @endforeach
                </div>
                @foreach (['min_float', 'max_float'] as $name)
                    @error($name)
                        <x-alert type="error" class="p-2 text-sm">{{ $message }}</x-alert>
                    @enderror
                @endforeach
            </fieldset>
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
