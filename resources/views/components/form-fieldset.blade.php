@props(['legend', 'heading' => 'h1'])

<section class="card mx-auto my-6 w-full max-w-sm p-6">
    <{{ $heading }} class="mb-6 text-2xl font-bold">{{ $legend }}</{{ $heading }}>
        <fieldset {{ $attributes->class(['flex flex-col gap-2']) }}>
            <legend class="sr-only">{{ $legend }}</legend>
            {{ $slot }}
        </fieldset>
</section>
