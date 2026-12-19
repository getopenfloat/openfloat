@extends('layouts.auth')

@section('title', 'Register for OpenFloat')
@section('heading', 'Create an account')

@section('content')
    <form method="POST" action="{{ route('register') }}" class="flex flex-col gap-4" data-send-link>
        @csrf
        <x-form-field name="display_name" label="Display name" :value="old('display_name', $displayName)" placeholder="The name other users will see"
            autocomplete="nickname" required autofocus maxlength="80" />
        <x-form-field name="email" label="Email" type="email" :value="old('email', $email)" placeholder="you@example.com"
            autocomplete="email" required maxlength="250" inputmode="email" />
        <x-form-field name="password" label="Password" type="password" placeholder="Choose a password"
            autocomplete="new-password" required minlength="8" hint="Use at least 8 characters." />
        <x-form-field name="password_confirmation" label="Confirm password" type="password"
            placeholder="Repeat your password" autocomplete="new-password" required minlength="8" />

        <button class="btn btn-primary mt-2" type="submit">Send verification link</button>
    </form>
    <p class="text-foreground-muted mt-3 text-center text-sm">
        Already have an account? <a class="text-primary text-sm font-semibold hover:underline"
            href="{{ route('login') }}">Sign in</a>
    </p>
@endsection
