@extends('layouts.app')

@section('title', $listing->snapshot->observed_name . ' | OpenFloat')

@section('content')
    <div class="mx-auto max-w-sm">
        <x-item-card :listing="$listing" :linked="false" />
    </div>
@endsection
