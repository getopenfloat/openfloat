@extends('layouts.app')

@section('title', 'Administrator sign-in to OpenFloat')

@section('content')
    <form method="POST" action="{{ route('admin.login') }}">
        @csrf

        <x-form-fieldset legend="Administrator sign-in">
            <x-form-field name="email" label="Email" type="email" placeholder="you@example.com" autocomplete="email"
                :value="old('email')" required autofocus maxlength="250" inputmode="email" />
            <x-form-field name="password" label="Password" type="password" placeholder="Your password"
                autocomplete="current-password" required />

            <button class="btn btn-primary mt-4" type="submit">Sign in</button>
        </x-form-fieldset>
    </form>
@endsection
