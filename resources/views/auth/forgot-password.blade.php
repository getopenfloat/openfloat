@extends('layouts.app')

@section('title', 'Reset your OpenFloat password')

@section('content')
    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <x-form-fieldset legend="Reset your password">
            <p>Enter the sign-in email address.</p>
            <x-form-field name="email" label="Email" type="email" :value="old('email')" placeholder="you@example.com"
                autocomplete="email" required autofocus maxlength="250" inputmode="email" />
            <button class="btn btn-primary mt-4" type="submit">Send reset link</button>
            <a class="py-2 text-center hover:underline" href="{{ route('login') }}">Back to sign in</a>
        </x-form-fieldset>
    </form>
@endsection
