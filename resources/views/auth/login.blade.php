@extends('layouts.app')

@section('title', 'Sign in to OpenFloat')

@section('content')
    <form method="POST" action="{{ route('login') }}">
        @csrf

        <fieldset class="fieldset mx-auto w-full max-w-xs rounded-box border border-base-300 bg-base-100 p-4">
            <legend class="fieldset-legend">Sign in</legend>

            <label class="label" for="email">Email</label>
            <input class="input w-full @error('email') input-error @enderror" id="email" name="email" type="email"
                value="{{ old('email') }}" placeholder="you@example.com" autocomplete="email"
                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror required autofocus
                maxlength="250" inputmode="email">
            @error('email')
                <p id="email-error" class="text-error" role="alert">{{ $message }}</p>
            @enderror

            <label class="label" for="password">Password</label>
            <input class="input w-full @error('password') input-error @enderror" id="password" name="password"
                type="password" placeholder="Your password" autocomplete="current-password"
                @error('password') aria-invalid="true" aria-describedby="password-error" @enderror required>
            @error('password')
                <p id="password-error" class="text-error" role="alert">{{ $message }}</p>
            @enderror

            <button class="btn btn-neutral mt-4" type="submit">Sign in</button>
            <a class="link link-hover py-2 text-center" href="{{ route('register') }}">Register</a>
        </fieldset>
    </form>
@endsection
