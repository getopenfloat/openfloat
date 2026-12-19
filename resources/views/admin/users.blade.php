@use('App\Enums\AccountState')

@extends('layouts.admin')

@section('title', 'Users | Administration')

@section('content')
    <h1 class="sr-only">Users</h1>
    <a class="btn btn-primary btn-sm mb-4" href="{{ route('admin.users.create') }}">Create user</a>

    <x-admin.filter-bar label="Filter users" :action="route('admin.users')" :messages="$errors->all()" data-admin-filters>
        <x-admin.filter-field id="users-query" label="Search" name="query" placeholder="ID, name, or email" maxlength="250"
            :value="old('query', $filters['query'] ?? '')" />

        <x-admin.filter-field id="users-state" label="Account state" type="select" name="state">
            @php($selectedState = old('state', $filters['state'] ?? ''))
            <option value="">All states</option>
            @foreach (AccountState::cases() as $state)
                <option value="{{ $state->value }}" @selected($selectedState === $state->value)>
                    {{ ucfirst($state->value) }}
                </option>
            @endforeach
        </x-admin.filter-field>

        <fieldset class="contents">
            <legend class="sr-only">Account creation date</legend>
            <x-admin.filter-field id="users-created-from" label="Created from" type="date" name="created_from"
                :value="old('created_from', $filters['created_from'] ?? '')" />

            <x-admin.filter-field id="users-created-to" label="Created to" type="date" name="created_to"
                :value="old('created_to', $filters['created_to'] ?? '')" />
        </fieldset>

        <input type="hidden" name="created_timezone" data-timezone-input
            data-timezone-labels="users-created-from,users-created-to" value="{{ config('app.timezone') }}">
    </x-admin.filter-bar>

    <div class="mt-6" data-admin-results aria-live="polite">
        @include('admin.partials.users-table', ['users' => $users])
    </div>
@endsection
