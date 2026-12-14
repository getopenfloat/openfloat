@extends('layouts.auth')

@section('title', 'Check your email - OpenFloat')
@section('heading', 'Check your email')

@section('content')
    <p>We sent a verification link to <strong class="break-all">{{ $email }}</strong>.</p>
    <p class="text-foreground-muted mt-3">Open the latest link within
        {{ config('auth.registration_link.expiry_seconds') / 60 }} minutes to confirm your registration.</p>
    @error('email')
        <x-alert type="error" class="mt-4">{{ $message }}</x-alert>
    @enderror
    <form method="POST" action="{{ route('verification.resend') }}" class="mt-6" data-send-link
        data-resend-after="{{ $resendAfter }}">
        @csrf
        <button type="submit" class="btn btn-primary w-full">Resend link</button>
    </form>
    <a class="text-primary mt-3 block text-center text-sm font-semibold hover:underline"
        href="{{ route('register') }}">Change registration details</a>
@endsection
