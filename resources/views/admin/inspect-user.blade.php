@use('App\Enums\AccountState')

@extends('layouts.admin')

@section('title', ($editing ? 'Manage ' : 'Inspect ') . $user->display_name . ' | Administration')

@section('content')
    <div class="flex flex-wrap gap-2">
        <a class="btn btn-sm" href="{{ route('admin.users', $listParams) }}">Back to Users</a>
        @if (!$editing && $user->state !== AccountState::Closed)
            <a class="btn btn-primary btn-sm" href="{{ route('admin.users.edit', $params) }}" data-admin-edit-link>
                Manage User
            </a>
        @endif
        @if (!$editing && $user->hasExpiredInvitation())
            <form method="POST" action="{{ route('admin.users.reinvite', $user) }}">
                @csrf
                <button class="btn btn-sm" type="submit">Re-invite user</button>
            </form>
        @endif
    </div>

    @include('admin.partials.user-header')

    <div data-admin-edit-panel>
        @if ($editing)
            @include('admin.partials.user-edit-form')
        @else
            @error('account')
                <x-alert type="error" class="mb-6">{{ $message }}</x-alert>
            @enderror
        @endif
    </div>

    <ul class="text-destructive mb-3 text-sm empty:hidden" aria-live="assertive" aria-atomic="true" data-filter-messages>
    </ul>
    <div data-admin-results data-admin-fragment="inventory" aria-live="polite">
        @include('admin.partials.user-inventory')
    </div>
@endsection
