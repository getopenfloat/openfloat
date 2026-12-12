@extends('layouts.app')

@section('title', 'Sign in to OpenFloat')

@section('content')
    <form method="POST" action="{{ route('login') }}">
        @csrf
        <x-form-fieldset legend="Sign in">
            <x-form-field name="email" label="Email" type="email" :value="old('email')" placeholder="you@example.com"
                autocomplete="email" required autofocus maxlength="250" inputmode="email" />
            <x-form-field name="password" label="Password" type="password" placeholder="Your password"
                autocomplete="current-password" required />
            <a class="self-end py-2 text-sm hover:underline" href="{{ route('password.request') }}">Forgot password?</a>

            <label class="mt-4 flex items-center gap-2">
                <input class="accent-primary h-4 w-4" type="checkbox" name="remember" value="1"
                    @checked(old('remember'))>
                Remember me
            </label>

            <button class="btn btn-primary mt-4" type="submit">Sign in</button>
            <a class="py-2 text-center hover:underline" href="{{ route('register') }}">I don't have an account</a>
        </x-form-fieldset>
    </form>
@endsection
