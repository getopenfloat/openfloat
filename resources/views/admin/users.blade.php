@use('App\Enums\AccountState')

@extends('layouts.admin')

@section('title', 'Administration - OpenFloat')

@section('content')
    <a class="btn btn-primary btn-sm mb-4" href="{{ route('admin.users.create') }}">Create user</a>

    <x-admin.filter-bar label="Filter users" :action="route('admin.users')" :messages="$errors->all()" data-admin-filters>
        <x-admin.filter-field for="users-query" label="Search">
            <input class="input" id="users-query" name="query" type="search" placeholder="ID, name, or email" maxlength="250"
                value="{{ old('query', $filters['query'] ?? '') }}">
        </x-admin.filter-field>

        <x-admin.filter-field for="users-state" label="Account state">
            @php($selectedState = old('state', $filters['state'] ?? ''))
            <x-admin.select id="users-state" name="state">
                <option value="">All states</option>
                @foreach (AccountState::cases() as $state)
                    <option value="{{ $state->value }}" @selected($selectedState === $state->value)>
                        {{ ucfirst($state->value) }}
                    </option>
                @endforeach
            </x-admin.select>
        </x-admin.filter-field>

        <x-admin.filter-field for="users-created-from" label="Created from">
            <input class="input" id="users-created-from" name="created_from" type="date"
                value="{{ old('created_from', $filters['created_from'] ?? '') }}">
        </x-admin.filter-field>

        <x-admin.filter-field for="users-created-to" label="Created to">
            <input class="input" id="users-created-to" name="created_to" type="date"
                value="{{ old('created_to', $filters['created_to'] ?? '') }}">
        </x-admin.filter-field>
    </x-admin.filter-bar>

    <div class="mt-6" data-admin-results aria-live="polite">
        @include('admin.partials.users-table', ['users' => $users])
    </div>
@endsection
