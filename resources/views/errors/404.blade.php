@extends('errors.minimal')

@section('title', 'Page not found | OpenFloat')
@section('message', 'This page is camouflaged 🫣')
@section('description', "We couldn't find the page you're looking for. Let's get you back to shopping for some skins.")

@section('image')
    <img class="mb-6 w-full max-w-xl dark:hidden" src="{{ asset('images/404/light.webp') }}" alt="404" width="1152"
        height="768" loading="lazy">
    <img class="mb-6 hidden w-full max-w-xl dark:block" src="{{ asset('images/404/dark.webp') }}" alt="404" width="1152"
        height="768" loading="lazy">
@endsection
