@use('App\Enums\ReportState')

@extends('layouts.admin')
@section('title', 'Reports | Administration')

@section('content')
    <x-admin.filter-bar label="Filter reports" :action="route('admin.reports')" :messages="$errors->all()" data-admin-filters>
        <x-admin.filter-field for="report-state" label="Report state">
            <x-admin.select id="report-state" name="state">
                <option value="">All states</option>
                @foreach (ReportState::cases() as $option)
                    <option value="{{ $option->value }}" @selected($option === $state)>{{ ucfirst($option->value) }}</option>
                @endforeach
            </x-admin.select>
        </x-admin.filter-field>
    </x-admin.filter-bar>

    <div class="mt-6" data-admin-results aria-live="polite">
        @include('admin.partials.reports-table')
    </div>
@endsection
