@extends('layouts.app')

@section('title', $listing->snapshot->observed_name . ' | OpenFloat')

@section('content')
    <div class="mx-auto max-w-sm">
        <p class="mb-4">Sold by <a class="font-semibold hover:underline"
                href="{{ route('profile.show', $listing->seller) }}">{{ $listing->seller->display_name }}</a></p>
        <x-item-card :listing="$listing" :linked="false" />
    </div>
@endsection
