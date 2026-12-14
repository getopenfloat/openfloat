@extends('layouts.app')

@section('title', 'Register for OpenFloat')

@section('content')
    <form method="POST" action="{{ route('register') }}" data-send-link>
        @csrf
        <x-form-fieldset legend="Create an account">
            <x-form-field name="display_name" label="Display name" :value="old('display_name', $displayName)"
                placeholder="The name other users will see" autocomplete="nickname" required autofocus maxlength="80" />
            <x-form-field name="email" label="Email" type="email" :value="old('email', $email)" placeholder="you@example.com"
                autocomplete="email" required maxlength="250" inputmode="email" />
            <x-form-field name="password" label="Password" type="password" placeholder="At least 8 characters"
                autocomplete="new-password" required minlength="8" />
            <x-form-field name="password_confirmation" label="Confirm password" type="password"
                placeholder="Repeat your password" autocomplete="new-password" required minlength="8" />

            <button class="btn btn-primary mt-4" type="submit">Send verification link</button>
            <a class="py-2 text-center hover:underline" href="{{ route('login') }}">I already have an
                account</a>
        </x-form-fieldset>
    </form>
@endsection
