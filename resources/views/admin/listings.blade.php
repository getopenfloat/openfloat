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
        'market' => ['Market availability', 'Any availability', ['on' => 'On market', 'off' => 'Off market']],
        'state' => [
            'State',
            'All states',
            collect(ListingState::cases())->mapWithKeys(fn($state) => [$state->value => ucfirst($state->value)]),
        ],
        'ends_in' => ['Ends in', 'Any deadline', $deadlines],
    ];
@endphp

@section('content')
    <x-filter-bar label="Filter listings" :action="route('admin.listings')" :messages="$errors->all()" data-listings-filters>
        <x-filter-field for="query" label="Search">
            <input id="query" type="search" name="query" class="input" placeholder="Listing title or ID" maxlength="250"
                value="{{ old('query', $filters['query'] ?? '') }}">
        </x-filter-field>
        @foreach ($selects as $name => [$label, $all, $options])
            <x-filter-field :for="$name" :label="$label">
                <x-admin.select :id="$name" :name="$name">
                    <option value="">{{ $all }}</option>
                    @foreach ($options as $value => $option)
                        <option value="{{ $value }}" @selected((string) old($name, $filters[$name] ?? '') === (string) $value)>{{ $option }}</option>
                    @endforeach
                </x-admin.select>
            </x-filter-field>
        @endforeach
    </x-filter-bar>
    <div class="mt-6" data-listings-results aria-live="polite">@include('partials.admin-listings-table')</div>
@endsection
