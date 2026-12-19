@php
    $listParams = $users->onFirstPage() ? $filters : [...$filters, 'page' => $users->currentPage()];
    $filtered = collect($filters)->except('created_timezone')->filter(fn($value) => filled($value))->isNotEmpty();
@endphp

<x-admin.table-extended :paginator="$users" :title="$filtered ? 'Search results' : 'All users'" :columns="['ID', 'Name', 'Email', 'Created', 'State', 'Actions']" empty="No users found.">
    <x-slot:colgroup>
        <colgroup>
            <col class="w-20">
            <col class="w-44">
            <col class="w-64">
            <col class="w-36">
            <col class="w-28">
            <col class="w-28">
        </colgroup>
    </x-slot:colgroup>

    <x-slot:icon>
        <x-icons.user class="size-5" />
    </x-slot:icon>

    @foreach ($users as $user)
        <x-admin.table-compact.row>
            <x-admin.table-compact.cell>{{ $user->id }}</x-admin.table-compact.cell>
            <x-admin.table-compact.cell class="font-medium">{{ $user->display_name }}</x-admin.table-compact.cell>
            <x-admin.table-compact.cell class="break-words">{{ $user->email ?? '—' }}</x-admin.table-compact.cell>
            <x-admin.table-compact.cell nowrap>
                <time
                    datetime="{{ $user->created_at->toIso8601String() }}">{{ $user->created_at->format('j M Y') }}</time>
            </x-admin.table-compact.cell>
            <x-admin.table-compact.cell>
                <x-admin.state-pill :state="$user->state" />
            </x-admin.table-compact.cell>
            <x-admin.table-compact.cell nowrap>
                <a class="btn btn-sm" href="{{ route('admin.users.show', ['user' => $user, ...$listParams]) }}"
                    aria-label="Inspect {{ $user->display_name }}">Inspect</a>
            </x-admin.table-compact.cell>
        </x-admin.table-compact.row>
    @endforeach
</x-admin.table-extended>
