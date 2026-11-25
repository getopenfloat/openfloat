@extends('layouts.app')
@section('title', 'Set your OpenFloat password')

@section('content')
    @isset($token)
        <form method="POST" action="{{ route('password.setup.store', $token) }}">
            @csrf
            <x-form-fieldset legend="Set your password">
                <x-form-field :errors="$errors" name="password" type="password" label="Password" autocomplete="new-password"
                    spellcheck="false" autocapitalize="none" placeholder="At least 8 characters" minlength="8" required
                    class="pr-12">
                    <button type="button" aria-label="Show password" aria-controls="password" aria-pressed="false"
                        class="text-foreground-muted hover:text-foreground focus-visible:outline-primary group absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-lg"
                        onclick="const input = this.form.elements.namedItem('password'); input.type = input.type === 'password' ? 'text' : 'password'; this.setAttribute('aria-pressed', input.type === 'text')">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z" />
                            <circle cx="12" cy="12" r="3" />
                            <path class="hidden group-aria-pressed:block" d="m3 3 18 18" />
                        </svg>
                    </button>
                </x-form-field>
                <x-form-field :errors="$errors" name="confirm_password" type="password" label="Confirm password"
                    autocomplete="new-password" minlength="8" required />
                <button type="submit" class="btn btn-primary">Set password</button>
            </x-form-fieldset>
        </form>
    @else
        @if (isset($invalid))
            <x-alert type="error">This password setup link is invalid or has expired.</x-alert>
        @else
            <x-alert type="success">Your password is set. You can now sign in.</x-alert>
        @endif
        <a class="btn btn-primary mt-4" href="{{ route('login') }}">Sign in</a>
    @endisset
@endsection
