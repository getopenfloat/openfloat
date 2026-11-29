@extends('layouts.admin')

@section('title', 'Administration - OpenFloat')

@section('content')
    {{-- statistics cards --}}

    <h1 class="text-2xl font-semibold">Welcome Back, <span class="text-primary">{{ Auth::user()->name }}</span>!</h1>
    <section class="mt-8 grid gap-4 md:grid-cols-2 xl:grid-cols-4" aria-label="Marketplace statistics">
        <x-admin.card label="Total users" :value="$totalUsers" :trend="$userCountTrend" />
        <x-admin.card label="Total user balance" :value="$totalBalance" compact suffix="$" />
        <x-admin.card label="Active listings" :value="$activeListings" />
        <x-admin.card label="Pending reports" :value="$pendingReportsCount" />
    </section>

    <div class="mt-8 grid items-start gap-6 xl:grid-cols-2">
        <x-admin.table-compact title="Pending Reports" :columns="['Listing', 'Reason', 'Reported']" empty="No reports are awaiting review.">
            <x-slot:icon>
                <x-icons.document class="size-5" />
            </x-slot:icon>
            <x-slot:action>
                <a class="btn btn-ghost btn-sm" href="{{ route('admin.reports') }}">See all</a>
            </x-slot:action>

            @foreach ($pendingReports as $report)
                <x-admin.table-compact.row>
                    <x-admin.table-compact.cell
                        class="font-medium">{{ $report->listing->title ?? '-' }}</x-admin.table-compact.cell>
                    <x-admin.table-compact.cell>
                        <span class="block max-w-56 truncate">{{ $report->reason }}</span>
                    </x-admin.table-compact.cell>
                    <x-admin.table-compact.cell nowrap>
                        <time datetime="{{ $report->created_at->toIso8601String() }}"
                            title="{{ $report->created_at->format('Y-m-d H:i') }}">{{ $report->created_at->diffForHumans() }}</time>
                    </x-admin.table-compact.cell>
                </x-admin.table-compact.row>
            @endforeach
        </x-admin.table-compact>

        <x-admin.table-compact title="Recent Activity" :columns="['Action', 'Target', 'When']" empty="No moderation activity yet.">
            <x-slot:icon>
                <x-icons.clock class="size-5" />
            </x-slot:icon>

            @foreach ($recentActions as $moderation)
                <x-admin.table-compact.row>
                    <x-admin.table-compact.cell>
                        <p class="font-medium">{{ Str::headline($moderation->kind->value) }}</p>
                        <p class="mt-1 opacity-70">by {{ $moderation->administrator->name }}</p>
                    </x-admin.table-compact.cell>
                    <x-admin.table-compact.cell>{{ $moderation->user?->display_name ?? ($moderation->listing->title ?? '-') }}</x-admin.table-compact.cell>
                    <x-admin.table-compact.cell nowrap>
                        <time datetime="{{ $moderation->created_at->toIso8601String() }}"
                            title="{{ $moderation->created_at->format('Y-m-d H:i') }}">{{ $moderation->created_at->diffForHumans() }}</time>
                    </x-admin.table-compact.cell>
                </x-admin.table-compact.row>
            @endforeach
        </x-admin.table-compact>
    </div>
@endsection
