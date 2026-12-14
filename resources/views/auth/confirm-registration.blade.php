@extends('layouts.auth')

@section('title', 'Confirm registration - OpenFloat')
@section('heading', 'Confirm registration')

@section('content')
    <p>Create an OpenFloat account for <strong class="break-all">{{ $email }}</strong>
        as <strong class="break-all">{{ $displayName }}</strong>?</p>
    <p class="text-foreground-muted mt-3">Only continue if you started this registration and chose the password.</p>
    <form method="POST" action="{{ request()->getRequestUri() }}" class="mt-6">
        @csrf
        <button type="submit" class="btn btn-primary w-full">Verify and create account</button>
    </form>
@endsection
