{{-- Account settings tabs. Pages fill @section('settings'). --}}
@extends('layouts.app')

@section('content')
    <x-page-header title="Account" :back="route('account.overview')" />
    <x-tabs class="mb-6" label="Account settings" :tabs="[
        ['Profile', route('profile.edit'), request()->routeIs('profile.edit')],
        ['Notifications', route('notifications.settings'), request()->routeIs('notifications.settings')],
        ['Credit', route('account.credit'), request()->routeIs('account.credit')],
    ]" />

    @yield('settings')
@endsection
