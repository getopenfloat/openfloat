@props(['instance', 'snapshot' => null, 'href' => null, 'description' => '', 'detailed' => false, 'title' => null])

<article {{ $attributes->class('border-border bg-card min-w-0 rounded-xl border') }}>
    <div class="flex flex-1 flex-col gap-3 p-4 text-sm">
        <x-item.heading :instance="$instance" :snapshot="$snapshot" :href="$href" :detailed="$detailed" :title="$title">
            @if ($detailed)
                {{ $controls ?? '' }}
            @endif
        </x-item.heading>

        <x-item.image :instance="$instance" :snapshot="$snapshot" :href="$href" :description="$description" :detailed="$detailed">
            @unless ($detailed)
                {{ $controls ?? '' }}
            @endunless
        </x-item.image>

        {{ $actions ?? '' }}
        <x-item.wear :instance="$instance" />
        {{ $slot }}
    </div>
</article>
