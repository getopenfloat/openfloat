@props(['attachments'])

@php
    $groups = $attachments
        ->sortBy('attachment_index')
        ->groupBy(fn($attachment) => $attachment->variant->item->category->attachment_kind->value);
@endphp

@foreach (['patch', 'charm', 'sticker'] as $kind)
    @if ($groups->has($kind))
        <ul class="grid w-full grid-cols-5 items-end gap-1">
            @foreach ($groups[$kind] as $attachment)
                <x-attachment :attachment="$attachment" />
            @endforeach
        </ul>
    @endif
@endforeach
