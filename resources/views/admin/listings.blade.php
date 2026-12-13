@use('App\Enums\ListingKind')
@use('App\Enums\ListingState')
@extends('layouts.admin')
@section('title', 'Listings | Administration')

@php
    $selects = [
        'kind' => [
            'Listing type',
            'All types',
            collect(ListingKind::cases())->mapWithKeys(fn($kind) => [$kind->value => $kind->label()]),
        ],
        'state' => [
            'State',
            'All states',
            collect(ListingState::cases())->mapWithKeys(fn($state) => [$state->value => ucfirst($state->value)]),
        ],
        'ends_in' => ['Ends in', 'Any deadline', $deadlines],
    ];
@endphp

@section('content')
    <h1 class="sr-only">Listings</h1>
    <x-admin.filter-bar label="Filter listings" :action="route('admin.listings')" :messages="$errors->all()" data-admin-filters>
        <x-admin.filter-field id="query" label="Search" name="query" placeholder="Listing title or ID" maxlength="250"
            :value="old('query', $filters['query'] ?? '')" />
        @foreach ($selects as $name => [$label, $all, $options])
            <x-admin.filter-field :id="$name" :label="$label" type="select" :name="$name">
                <option value="">{{ $all }}</option>
                @foreach ($options as $value => $option)
                    <option value="{{ $value }}" @selected((string) old($name, $filters[$name] ?? '') === (string) $value)>{{ $option }}</option>
                @endforeach
            </x-admin.filter-field>
        @endforeach
    </x-admin.filter-bar>
    <div class="mt-6" data-admin-results aria-live="polite">@include('admin.partials.listings-table')</div>
@endsection
