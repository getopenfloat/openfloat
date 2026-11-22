@props(['action'])

<form method="POST" action="{{ $action }}"
    {{ $attributes->class(['border-border bg-card mb-6 flex flex-col gap-4 rounded-xl border p-5']) }}
    data-admin-edit-form>
    @csrf
    {{ $slot }}
</form>
