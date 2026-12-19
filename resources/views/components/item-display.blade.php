@props(['instance', 'snapshot' => null, 'href' => null, 'description' => '', 'linkContext' => null])

<article {{ $attributes->class('card flex min-w-0 flex-col gap-3 p-3 text-sm') }}>
    <x-item.image :instance="$instance" :snapshot="$snapshot" :href="$href" :description="$description">
        <x-slot:badge>{{ $badge ?? '' }}</x-slot:badge>
        {{ $controls ?? '' }}
    </x-item.image>

    <div class="flex flex-1 flex-col gap-3 px-1 pb-1">
        <x-item.heading :instance="$instance" :snapshot="$snapshot" :href="$href" :context="$linkContext" />
        {{ $actions ?? '' }}
        <x-item.wear class="mt-auto" :instance="$instance" />
        {{ $slot }}
    </div>
</article>
