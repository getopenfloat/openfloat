@extends('layouts.app')

@section('title', 'Check your email - OpenFloat')

@section('content')
    <x-form-fieldset legend="Check your email">
        <p class="text-sm">We sent a verification link to <strong class="break-all">{{ $email }}</strong>.</p>
        <p class="text-foreground-muted text-sm">Open the latest link within
            {{ config('auth.registration_link.expiry_seconds') / 60 }} minutes to confirm your registration.</p>
        @error('email')
            <x-alert type="error">{{ $message }}</x-alert>
        @enderror
        <form method="POST" action="{{ route('verification.resend') }}" data-send-link
            data-resend-after="{{ $resendAfter }}">
            @csrf
            <button type="submit" class="btn btn-secondary w-full">Resend link</button>
        </form>
        <a class="py-2 text-center hover:underline" href="{{ route('register') }}">Change registration details</a>
    </x-form-fieldset>
@endsection
