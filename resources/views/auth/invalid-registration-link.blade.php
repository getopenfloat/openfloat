@extends('layouts.auth')

@section('title', 'Invalid verification link - OpenFloat')
@section('heading', 'Invalid verification link')

@section('content')
    @if ($canResend)
        <p>This link is invalid or has expired. Open your latest email or request a new link.</p>
        <a class="btn btn-primary mt-6" href="{{ route('verification.notice') }}">Back to email verification</a>
    @else
        <p>This link is invalid or has expired. Register again to receive a new link.</p>
        <a class="btn btn-primary mt-6" href="{{ route('register') }}">Return to registration</a>
    @endif
@endsection
