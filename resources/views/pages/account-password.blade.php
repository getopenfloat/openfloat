@extends('layouts.app')

@section('title', 'Change password | OpenFloat')

@section('content')
    @include('partials.account-tabs')

    <form class="mx-auto max-w-xl" method="POST" action="{{ route('account.password.update') }}">
        @csrf
        @method('PATCH')

        <h1 class="mb-2 text-3xl font-bold">Change password</h1>
        <p class="text-foreground-muted mb-8">Enter your current password, then the new one twice. It can't be a password
            you've used before. "Remember me" sign-ins on other devices will stop working.</p>

        <div class="flex flex-col gap-6">
            <x-form-field name="current_password" label="Current password" type="password" autocomplete="current-password"
                required />
            <x-form-field name="password" label="New password" type="password" autocomplete="new-password" minlength="8"
                required />
            <x-form-field name="password_confirmation" label="Confirm new password" type="password"
                autocomplete="new-password" minlength="8" required />

            <div>
                <button class="btn btn-primary" type="submit">Change password</button>
            </div>
        </div>
    </form>
@endsection
