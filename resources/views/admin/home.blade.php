@extends('layouts.app')

@section('title', 'Administration - OpenFloat')

@section('content')
    <h1 class="text-2xl font-semibold">Welcome Back, {{ Auth::user()->name }}!</h1>
    <section class="mt-8 grid gap-4 md:grid-cols-3" aria-label="Marketplace statistics">
        @php
            $cards = [
                [
                    'label' => 'Total users',
                    'value' => $totalUsers,
                    'trend' => $registrationTrend,
                ],
                [
                    'label' => 'Active listings',
                    'value' => $activeListings,
                ],
                [
                    'label' => 'Pending reports',
                    'value' => $pendingReportsCount,
                ],
            ];
        @endphp
        @foreach ($cards as $card)
            <div class="border-border bg-card rounded-xl border p-5">
                <h2 class="text-l font-medium">{{ $card['label'] }}</h2>
                <p class="mt-3 text-5xl font-semibold tabular-nums">{{ number_format($card['value']) }}</p>
                @isset($card['trend'])
                    @php
                        $trend = $card['trend'];
                        $direction = $trend['percentage'] <=> 0;
                        $trendLabel =
                            ($direction > 0 ? '+' : ($direction < 0 ? '-' : '')) .
                            rtrim(rtrim(number_format(abs($trend['percentage']), 1, '.', ''), '0'), '.') .
                            '% in the last 7 days';
                    @endphp
                    <p @class([
                        'mt-1 flex items-center gap-1.5 text-xs',
                        'text-success' => $direction > 0,
                        'text-destructive' => $direction < 0,
                        'text-foreground/70' => $direction === 0,
                    ])>
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" class="size-4 shrink-0"
                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                            stroke-linejoin="round" aria-hidden="true">
                            @if ($direction > 0)
                                <path d="M16 7h6v6" />
                                <path d="m22 7-8.5 8.5-5-5L2 17" />
                            @elseif ($direction < 0)
                                <path d="M16 17h6v-6" />
                                <path d="m22 17-8.5-8.5-5 5L2 7" />
                            @else
                                <path d="M18 8L22 12L18 16" />
                                <path d="M2 12H22" />
                            @endif
                        </svg>
                        <span>{{ $trendLabel }}</span>
                    </p>
                @endisset
            </div>
        @endforeach
    </section>

    <div class="mt-8 grid gap-6 xl:grid-cols-2">
        <section class="border-border bg-card min-w-0 rounded-xl border" aria-labelledby="pending-reports-title">
            <div class="border-border flex flex-wrap items-center justify-between gap-3 border-b p-5">
                <div>
                    <h2 id="pending-reports-title" class="flex items-center gap-2 font-semibold">
                        <svg xmlns="http://www.w3.org/2000/svg" class="size-5" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                            aria-hidden="true">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z" />
                            <path d="M14 2v6h6M8 13h8M8 17h6" />
                        </svg>
                        Pending Reports
                    </h2>

                </div>
                <button class="btn btn-ghost btn-sm" type="button" disabled>See all</button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-border border-b">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-medium">Listing</th>
                            <th scope="col" class="px-5 py-3 font-medium">Reported</th>
                        </tr>
                    </thead>
                    <tbody class="divide-border divide-y">
                        @forelse ($pendingReports as $report)
                            <tr>
                                <td class="px-5 py-4">
                                    <p class="font-medium">{{ $report->listing->title }}</p>
                                    <p class="mt-1 opacity-70">{{ Str::limit($report->reason, 100) }}</p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <time datetime="{{ $report->created_at->toIso8601String() }}"
                                        title="{{ $report->created_at->format('Y-m-d H:i') }}">{{ $report->created_at->diffForHumans() }}</time>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="2" class="px-5 py-8 text-center opacity-70">No reports are awaiting review.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="border-border bg-card min-w-0 rounded-xl border" aria-labelledby="recent-actions-title">
            <div class="border-border border-b p-5">
                <h2 id="recent-actions-title" class="flex items-center gap-2 font-semibold">
                    <svg xmlns="http://www.w3.org/2000/svg" class="size-5" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                        aria-hidden="true">
                        <circle cx="12" cy="12" r="10" />
                        <path d="M12 6v6l4 2" />
                    </svg>
                    Recent Activity
                </h2>
            </div>
            <ul class="divide-border divide-y">
                @forelse ($recentActions as $action)
                    <li class="p-5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="font-medium">{{ Str::headline($action->kind->value) }}</p>
                            <time class="text-xs opacity-70" datetime="{{ $action->created_at->toIso8601String() }}"
                                title="{{ $action->created_at->format('Y-m-d H:i') }}">{{ $action->created_at->diffForHumans() }}</time>
                        </div>
                        <p class="mt-2 text-sm">
                            {{ $action->administrator->name }} &middot;
                            @if ($action->user)
                                {{ $action->user->display_name }}
                            @else
                                {{ $action->listing->title }}
                            @endif
                        </p>
                    </li>
                @empty
                    <li class="p-8 text-center text-sm opacity-70">No moderation activity yet.</li>
                @endforelse
            </ul>
        </section>
    </div>
@endsection
