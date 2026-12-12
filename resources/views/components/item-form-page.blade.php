@props(['title', 'description' => null, 'instance', 'snapshot'])

<div class="mx-auto max-w-5xl">
    <x-page-header class="mb-8" :title="$title" :description="$description" />

    <div class="grid items-start gap-6 md:grid-cols-[18rem_minmax(0,1fr)]">
        <div>
            <x-item-display :instance="$instance" :snapshot="$snapshot" />
        </div>
        <div class="card flex flex-col gap-6 p-6">
            {{ $slot }}
        </div>
    </div>
</div>
