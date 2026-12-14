@extends('layouts.app')

@section('title', 'Invalid verification link - OpenFloat')

@section('content')
    <section class="card mx-auto my-6 flex w-full max-w-sm flex-col gap-4 p-6">
        <h1 class="flex items-center gap-2 text-2xl font-bold">
            <x-icons.warning class="h-6 w-6 shrink-0" />
            Invalid verification link
        </h1>
        @if ($canResend)
            <p class="text-sm">This link is invalid or has expired. Open your latest email or request a new link.</p>
            <a class="btn btn-primary" href="{{ route('verification.notice') }}">Back to email verification</a>
        @else
            <p class="text-sm">This link is invalid or has expired. Register again to receive a new link.</p>
            <a class="btn btn-primary" href="{{ route('register') }}">Return to registration</a>
        @endif
    </section>
@endsection
