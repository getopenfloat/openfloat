@use('App\Enums\ReportState')

@extends('layouts.admin')
@section('title', 'Reports | Administration')

@section('content')
    <h1 class="sr-only">Reports</h1>
    <x-admin.filter-bar label="Filter reports" :action="route('admin.reports')" :messages="$errors->all()" data-admin-filters>
        <x-admin.filter-field id="reports-query" label="Search" name="query" placeholder="Listing or reporter" maxlength="250"
            :value="$listParams['query'] ?? ''" />

        <x-admin.filter-field id="report-state" label="Report state" type="select" name="state">
            <option value="">All states</option>
            @foreach (ReportState::cases() as $option)
                <option value="{{ $option->value }}" @selected($option === $state)>{{ ucfirst($option->value) }}</option>
            @endforeach
        </x-admin.filter-field>
    </x-admin.filter-bar>

    <div class="mt-6" data-admin-results aria-live="polite">
        @include('admin.partials.reports-table')
    </div>
@endsection
