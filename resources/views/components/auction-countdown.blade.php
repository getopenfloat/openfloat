@props(['listing'])

<time {{ $attributes->class(['tooltip', 'tooltip-end', 'tabular-nums']) }}
    datetime="{{ $listing->deadline->toIso8601String() }}" data-deadline="{{ $listing->deadline->toIso8601String() }}"
    data-tip="Auction ends {{ $listing->deadline->format('d M Y, H:i T') }}">
    --:--:--
</time>
