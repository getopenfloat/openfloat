@extends('layouts.auth')

@section('title', 'Administrator sign-in to OpenFloat')
@section('heading', 'Administrator sign-in')

@section('content')
    <form method="POST" action="{{ route('admin.login') }}" class="flex flex-col gap-4">
        @csrf
        <x-form-field name="email" label="Email" type="email" placeholder="you@example.com" autocomplete="email"
            :value="old('email')" required autofocus maxlength="250" inputmode="email" />
        <x-form-field name="password" label="Password" type="password" placeholder="Enter your password"
            autocomplete="current-password" required />

        <button class="btn btn-primary mt-2" type="submit">Sign in</button>
    </form>
@endsection
