@extends('layouts.app')
@section('title', 'Set your OpenFloat password')

@section('content')
    @isset($token)
        <form method="POST" action="{{ route('password.setup.store', $token) }}">
            @csrf
            <x-form-fieldset legend="Set your password">
                <x-form-field :errors="$errors" name="password" type="password" label="Password" autocomplete="new-password"
                    spellcheck="false" autocapitalize="none" placeholder="At least 8 characters" minlength="8" required />
                <x-form-field :errors="$errors" name="password_confirmation" type="password" label="Confirm password"
                    autocomplete="new-password" minlength="8" required />
                <button type="submit" class="btn btn-primary">Set password</button>
            </x-form-fieldset>
        </form>
    @else
        <x-alert type="error">This password setup link is invalid or has expired.</x-alert>
        <a class="btn btn-primary mt-4" href="{{ route('login') }}">Sign in</a>
    @endisset
@endsection
