@extends('layouts.auth')

@section('title', 'Choose a new OpenFloat password')
@section('heading', isset($token) ? 'Choose a new password' : 'Invalid password link')

@section('content')
    @isset($token)
        <form method="POST" action="{{ route('password.setup.store', $token) }}" class="flex flex-col gap-4">
            @csrf
            <x-form-field name="password" label="Password" type="password" autocomplete="new-password"
                placeholder="At least 8 characters" minlength="8" required />
            <x-form-field name="password_confirmation" label="Confirm password" type="password"
                placeholder="Repeat your password" autocomplete="new-password" minlength="8" required />
            <button type="submit" class="btn btn-primary mt-2">Save password</button>
        </form>
    @else
        <x-alert type="error">This password link is invalid or has expired.</x-alert>
        <a class="btn btn-primary mt-6" href="{{ route('login') }}">Sign in</a>
    @endisset
@endsection
