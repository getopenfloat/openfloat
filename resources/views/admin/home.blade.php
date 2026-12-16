@extends('layouts.admin')

@section('title', 'Administration - OpenFloat')

@section('content')
    <div class="-mx-2 sm:mx-0">
        <div class="flex items-center justify-between">
            <h1 class="text-2xl font-semibold sm:text-3xl">Welcome Back, <span
                    class="text-primary">{{ Auth::user()->name }}</span>!</h1>
        </div>

        <section class="mt-5 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4" aria-label="Marketplace statistics">
            <x-admin.card label="Total users" :value="$totalUsers" :trend="$userCountTrend" icon="user" />
            <x-admin.card label="User balance" :value="$totalBalance" compact icon="credit" hint="Credits held" />
            <x-admin.card label="Active listings" :value="$activeListings" icon="box" hint="On market now" />
            <x-admin.card label="Pending reports" :value="$pendingReportsCount" icon="document" :highlight="$pendingReportsCount > 0" :hint="$pendingReports->isNotEmpty()
                ? 'Oldest · ' . $pendingReports->first()->created_at->diffForHumans()
                : 'All caught up'" />
        </section>

        <div class="my-5 flex flex-wrap items-center justify-between gap-4 sm:flex-nowrap">
            <x-tabs label="Dashboard" class="dashboard-tabs w-full sm:flex-1" :tabs="[
                ['Analytics', route('admin.home', ['days' => $days]), !$actions],
                [
                    'Action centre',
                    route('admin.home', ['tab' => 'actions', 'days' => $days]),
                    $actions,
                    $pendingReportsCount,
                ],
            ]" />
            @unless ($actions)
                <form method="GET" action="{{ route('admin.home') }}"
                    class="flex w-full items-center justify-between gap-2 sm:w-auto">
                    <label class="text-foreground-muted text-sm sm:sr-only" for="dashboard-period">Date range</label>
                    <select class="input" id="dashboard-period" name="days">
                        @foreach ($periods as $period)
                            <option value="{{ $period }}" @selected($days === $period)>Last {{ $period }} days
                            </option>
                        @endforeach
                    </select>
                    <noscript><button class="btn btn-sm" type="submit">Apply</button></noscript>
                </form>
            @endunless
        </div>

        @if ($actions)
            @include('admin.partials.action-centre')
        @else
            @include('admin.partials.analytics')
        @endif
    </div>
@endsection
