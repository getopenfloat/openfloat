@props(['legend'])

<fieldset
    {{ $attributes->class(['mx-auto flex max-w-xs flex-col gap-2 rounded-xl border border-border bg-card p-4']) }}>
    <legend class="px-1 font-semibold">{{ $legend }}</legend>
    {{ $slot }}
</fieldset>
