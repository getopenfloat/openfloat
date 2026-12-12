@props(['action'])

<form method="POST" action="{{ $action }}" {{ $attributes->class(['card mb-6 flex flex-col gap-4 p-5']) }}
    data-admin-edit-form>
    @csrf
    {{ $slot }}
</form>
