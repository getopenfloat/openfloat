@php
    $listParams = $users->onFirstPage() ? $filters : [...$filters, 'page' => $users->currentPage()];
@endphp

<x-table-extended :paginator="$users" title="All Users" :columns="['ID', 'Name', 'Email', 'Created', 'State', 'Actions']" empty="No users found.">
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
        <svg xmlns="http://www.w3.org/2000/svg" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"
            stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
            <circle cx="12" cy="7" r="4" />
        </svg>
    </x-slot:icon>

    @foreach ($users as $user)
        <x-table-compact.row>
            <x-table-compact.cell>{{ $user->id }}</x-table-compact.cell>
            <x-table-compact.cell class="font-medium">{{ $user->display_name }}</x-table-compact.cell>
            <x-table-compact.cell class="break-words">{{ $user->email ?? '—' }}</x-table-compact.cell>
            <x-table-compact.cell nowrap>
                <time
                    datetime="{{ $user->created_at->toIso8601String() }}">{{ $user->created_at->format('j M Y') }}</time>
            </x-table-compact.cell>
            <x-table-compact.cell>
                <x-account-state-pill :state="$user->state" />
            </x-table-compact.cell>
            <x-table-compact.cell nowrap>
                <a class="btn btn-secondary btn-sm"
                    href="{{ route('admin.users.show', ['user' => $user, ...$listParams]) }}"
                    aria-label="Inspect {{ $user->display_name }}">Inspect</a>
            </x-table-compact.cell>
        </x-table-compact.row>
    @endforeach
</x-table-extended>
