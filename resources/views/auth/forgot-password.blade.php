@extends('layouts.auth')

@section('title', 'Reset your OpenFloat password')
@section('heading', 'Reset your password')
@section('description', 'Enter the email address you use to sign in.')

@section('content')
    <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-4">
        @csrf
        <x-form-field name="email" label="Email" type="email" :value="old('email')" placeholder="you@example.com"
            autocomplete="email" required autofocus maxlength="250" inputmode="email" />
        <button class="btn btn-primary mt-2" type="submit">Send reset link</button>
    </form>
    <a class="text-primary mt-3 block text-center text-sm font-semibold hover:underline" href="{{ route('login') }}">Back to
        sign in</a>
@endsection
