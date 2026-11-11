@extends('layouts.app')

@section('title', 'Register for OpenFloat')

@section('content')
    <form method="POST" action="{{ route('register') }}">
        @csrf

        <fieldset class="fieldset mx-auto w-full max-w-xs rounded-box border border-base-300 bg-base-100 p-4">
            <legend class="fieldset-legend">Create an account</legend>

            <label class="label" for="display_name">Display name</label>
            <input class="input w-full @error('display_name') input-error @enderror" id="display_name" name="display_name"
                type="text" value="{{ old('display_name') }}" placeholder="The name other users will see"
                autocomplete="nickname"
                @error('display_name') aria-invalid="true" aria-describedby="display_name-error" @enderror required
                autofocus maxlength="80">
            @error('display_name')
                <p id="display_name-error" class="text-error" role="alert">{{ $message }}</p>
            @enderror

            <label class="label" for="email">Email</label>
            <input class="input w-full @error('email') input-error @enderror" id="email" name="email" type="email"
                value="{{ old('email') }}" placeholder="you@example.com" autocomplete="email"
                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror required maxlength="250"
                inputmode="email">
            @error('email')
                <p id="email-error" class="text-error" role="alert">{{ $message }}</p>
            @enderror

            <label class="label" for="password">Password</label>
            <input class="input w-full @error('password') input-error @enderror" id="password" name="password"
                type="password" placeholder="At least 8 characters" autocomplete="new-password"
                @error('password') aria-invalid="true" aria-describedby="password-error" @enderror required minlength="8">
            @error('password')
                <p id="password-error" class="text-error" role="alert">{{ $message }}</p>
            @enderror

            <label class="label" for="password-confirm">Confirm password</label>
            <input class="input w-full" id="password-confirm" name="password_confirmation" type="password"
                placeholder="Repeat your password" autocomplete="new-password" required minlength="8">

            <button class="btn btn-neutral mt-4" type="submit">Create account</button>
            <a class="link link-hover py-2 text-center" href="{{ route('login') }}">I already have an account</a>
        </fieldset>
    </form>
@endsection
