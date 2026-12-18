@use('App\Enums\Exterior')

@props(['float' => null, 'min' => 0, 'max' => 1])

<div {{ $attributes->class(['relative', 'h-2']) }}>
    <div class="relative h-full overflow-hidden rounded-full">
        @foreach (['opacity-20', ''] as $layer)
            <div @class(['absolute inset-0 flex', $layer])
                @if ($layer === '') style="clip-path: inset(0 {{ (1 - $max) * 100 }}% 0 {{ $min * 100 }}%)" @endif>
                @foreach (Exterior::cases() as $exterior)
                    <div class="{{ $exterior->color() }}"
                        style="width: {{ ($exterior->maxFloat() - $exterior->minFloat()) * 100 }}%"></div>
                @endforeach
            </div>
        @endforeach
    </div>
    @if ($float !== null)
        <div class="bg-foreground ring-card absolute top-1/2 h-3 w-1 -translate-x-1/2 -translate-y-1/2 rounded-full ring-2"
            style="left: {{ $float * 100 }}%"></div>
    @endif
</div>
