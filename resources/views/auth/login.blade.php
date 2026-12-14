@extends('layouts.auth')

@section('title', 'Sign in to OpenFloat')
@section('heading', 'Sign in')
@section('description', 'Manage your listings, bids, and purchases.')

@section('content')
    <form method="POST" action="{{ route('login') }}" class="flex flex-col gap-4">
        @csrf
        <x-form-field name="email" label="Email" type="email" :value="old('email')" placeholder="you@example.com"
            autocomplete="email" required autofocus maxlength="250" inputmode="email" />
        <x-form-field name="password" label="Password" type="password" placeholder="Enter your password"
            autocomplete="current-password" required />

        <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
            <label class="flex items-center gap-2">
                <input class="accent-primary size-4.5" type="checkbox" name="remember" value="1"
                    @checked(old('remember'))>
                Remember me
            </label>
            <a class="text-primary text-sm font-semibold hover:underline" href="{{ route('password.request') }}">Forgot
                password?</a>
        </div>

        <button class="btn btn-primary mt-2" type="submit">Sign in</button>
    </form>
    <p class="text-foreground-muted mt-3 text-center text-sm">
        Don't have an account? <a class="text-primary text-sm font-semibold hover:underline"
            href="{{ route('register') }}">Register</a>
    </p>
@endsection
