{{--
    A titled card holding a compact table.
    Props: title, columns (header labels), empty.
    Slots: default (rows), description, icon, action, colgroup (fixed column layout).
--}}
@props(['title', 'columns' => [], 'empty' => 'Nothing to show yet.'])

<section {{ $attributes->class(['card min-w-0']) }} aria-label="{{ $title }}">
    <div class="border-border flex flex-wrap items-center justify-between gap-3 border-b p-5">
        <div>
            <h2 class="flex items-center gap-2 font-semibold">
                {{ $icon ?? '' }}
                {{ $title }}
            </h2>
            @isset($description)
                <p class="text-foreground-muted mt-1 text-sm">{{ $description }}</p>
            @endisset
        </div>
        {{ $action ?? '' }}
    </div>
    <div class="overflow-x-auto">
        <table @class([
            'w-full text-left text-sm',
            'table-fixed' => isset($colgroup) && $colgroup->hasActualContent(),
        ])>
            {{ $colgroup ?? '' }}
            <thead class="border-border border-b">
                <tr>
                    @foreach ($columns as $column)
                        <th scope="col" class="px-5 py-3 font-medium">{{ $column }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @if ($slot->hasActualContent())
                    {{ $slot }}
                @else
                    <tr>
                        <td colspan="{{ max(count($columns), 1) }}" class="px-5 py-8 text-center opacity-70">
                            {{ $empty }}</td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
</section>
