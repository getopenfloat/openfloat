@extends('layouts.app')

@section('title', 'Confirm registration - OpenFloat')

@section('content')
    <form method="POST" action="{{ request()->getRequestUri() }}">
        @csrf
        <x-form-fieldset legend="Confirm registration">
            <p class="text-sm">Create an OpenFloat account for <strong class="break-all">{{ $email }}</strong>
                as <strong class="break-all">{{ $displayName }}</strong>?</p>
            <p class="text-foreground-muted text-sm">Only continue if you started this registration and chose the password.
            </p>
            <button type="submit" class="btn btn-primary">Verify and create account</button>
        </x-form-fieldset>
    </form>
@endsection
