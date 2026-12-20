{{-- Account settings tabs. Pages fill @section('settings'). --}}
@extends('layouts.app')

@section('content')
    @php
        $tabs = [];
        if (auth()->user()->can('update', auth()->user())) {
            $tabs[] = ['Profile', route('profile.edit'), request()->routeIs('profile.edit')];
        }
        $tabs[] = ['Notifications', route('notifications.settings'), request()->routeIs('notifications.settings')];
        $tabs[] = ['Credit', route('account.credit'), request()->routeIs('account.credit')];
    @endphp
    <x-page-header title="Account" :back="route('account.overview')" />
    <x-tabs class="mb-6" label="Account settings" :tabs="$tabs" />

    @yield('settings')
@endsection
