@use('App\Enums\AccountState')

@extends('layouts.admin')

@php
    $headers = ['ID', 'Name', 'Email', 'Created', 'State', 'Actions'];
@endphp

@section('title', 'Administration - OpenFloat')

@section('content')
    <x-filter-bar label="Filter users" :action="route('admin.users')" :messages="$errors->all()">
        <x-filter-field for="users-query" label="Search">
            <input class="input" id="users-query" name="query" type="search" placeholder="ID, name, or email" maxlength="250"
                value="{{ old('query', $filters['query'] ?? '') }}">
        </x-filter-field>

        <x-filter-field for="users-state" label="Account state">
            @php
                $stateOptions = ['' => 'All states'];
                foreach (AccountState::cases() as $state) {
                    $stateOptions[$state->value] = ucfirst($state->value);
                }
                $selectedState = old('state', $filters['state'] ?? '');
                $selectedState = isset($stateOptions[$selectedState]) ? $selectedState : '';
            @endphp

            <x-dropdown id="users-state-options" class="absolute inset-x-0 top-full z-20">
                <x-slot:trigger id="users-state" class="input h-10 w-full justify-between font-normal">
                    <span data-dropdown-selection>{{ $stateOptions[$selectedState] }}</span>
                    <svg class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m6 9 6 6 6-6" />
                    </svg>
                </x-slot:trigger>

                <fieldset class="p-1">
                    @foreach ($stateOptions as $value => $label)
                        <label
                            class="btn btn-ghost btn-sm has-checked:bg-primary/12 has-focus-visible:outline-primary has-focus-visible:outline-2 has-focus-visible:-outline-offset-2 relative w-full justify-start font-normal">
                            <input class="absolute inset-0 size-full cursor-pointer opacity-0" type="radio" name="state"
                                value="{{ $value }}" @checked($selectedState === $value)>
                            {{ $label }}
                        </label>
                    @endforeach
                </fieldset>
            </x-dropdown>
        </x-filter-field>

        <x-filter-field for="users-created-from" label="Created from">
            <input class="input" id="users-created-from" name="created_from" type="date"
                value="{{ old('created_from', $filters['created_from'] ?? '') }}">
        </x-filter-field>

        <x-filter-field for="users-created-to" label="Created to">
            <input class="input" id="users-created-to" name="created_to" type="date"
                value="{{ old('created_to', $filters['created_to'] ?? '') }}">
        </x-filter-field>
    </x-filter-bar>

    <x-table-extended :paginator="$users" class="mt-6" title="All Users" :columns="$headers" empty="No users found.">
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
                <x-table-compact.cell>{{ $user->email ?? '—' }}</x-table-compact.cell>
                <x-table-compact.cell nowrap>
                    <time
                        datetime="{{ $user->created_at->toIso8601String() }}">{{ $user->created_at->format('j M Y') }}</time>
                </x-table-compact.cell>
                <x-table-compact.cell>
                    <x-account-state-pill :state="$user->state" />
                </x-table-compact.cell>
                <x-table-compact.cell nowrap>
                    <button class="btn btn-ghost btn-sm" type="button" disabled>Inspect</button>
                    @if ($user->state !== AccountState::Closed)
                        <button class="btn btn-ghost btn-sm" type="button" disabled>Edit</button>
                    @endif
                </x-table-compact.cell>
            </x-table-compact.row>
        @endforeach
    </x-table-extended>
@endsection
