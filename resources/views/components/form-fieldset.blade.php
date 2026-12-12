@props(['legend'])

<section class="card mx-auto my-6 w-full max-w-sm p-6">
    <h1 class="mb-6 text-2xl font-bold">{{ $legend }}</h1>
    <fieldset {{ $attributes->class(['flex flex-col gap-2']) }}>
        <legend class="sr-only">{{ $legend }}</legend>
        {{ $slot }}
    </fieldset>
</section>
