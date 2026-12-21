@extends('layouts.app')

@section('title', 'My area | OpenFloat')

@section('content')
    @php
        $user = auth()->user();

        // Groups of rows: [url, icon, label, count, badge text or null].
        $groups = [
            'Selling' => [
                [route('inventory'), 'box', 'Items', $counts['items'], null],
                [route('listings.index', ['status' => 'draft']), 'document', 'Drafts', $todo['drafts'], null],
                [route('listings.index', ['status' => 'active']), 'tag', 'On sale', $counts['active'], null],
                [route('account.trades', 'sales'), 'trend-up', 'Sales', $counts['sales'], null],
            ],
            'Buying' => [
                [
                    route('account.bids'),
                    'gavel',
                    'Bids',
                    $counts['bidding'],
                    $todo['outbid'] ? $todo['outbid'] . ' outbid' : null,
                ],
                [
                    route('following'),
                    'heart',
                    'Watchlist',
                    $counts['following'],
                    $todo['ending'] ? $todo['ending'] . ' ending today' : null,
                ],
                [
                    route('account.trades', 'purchases'),
                    'shopping-bag',
                    'Purchases',
                    $counts['purchases'],
                    $todo['unrated'] ? $todo['unrated'] . ' to rate' : null,
                ],
                [route('price-alerts.index'), 'bell', 'Price alerts', $counts['alerts'], null],
            ],
            'Account' => [
                [route('account.credit'), 'credit', 'Credit', null, null],
                [route('account.stats'), 'chart-column', 'Statistics', null, null],
                [
                    $user->can('update', $user) ? route('profile.edit') : route('notifications.settings'),
                    'settings',
                    'Account settings',
                    null,
                    null,
                ],
                [route('profile.show', $user), 'user', 'Public profile', null, null],
            ],
        ];
    @endphp

    <div class="mx-auto max-w-2xl">
        <section class="mb-8 flex flex-wrap items-center gap-4 print:mb-2">
            <x-avatar class="size-14 text-xl print:size-8 print:text-base" :user="$user" />
            <h1 class="min-w-0 flex-1 text-2xl font-bold print:text-lg">{{ $user->display_name }}</h1>
            @can('activeAccount', \App\Models\User::class)
                <a class="btn btn-primary" href="{{ route('inventory') }}">Sell an item</a>
            @endcan
        </section>

        @foreach ($groups as $heading => $rows)
            <section class="mb-6 print:mb-1">
                <h2 class="text-foreground-muted mb-2 px-1 text-sm font-semibold print:mb-0">{{ $heading }}</h2>
                <ul class="card divide-border divide-y overflow-hidden">
                    @foreach ($rows as [$url, $icon, $label, $count, $badge])
                        <li>
                            <a class="hover:bg-foreground/5 flex items-center gap-3 px-4 py-3 transition-colors"
                                href="{{ $url }}">
                                <span aria-hidden="true" class="text-foreground-muted shrink-0">
                                    <x-dynamic-component class="size-5" :component="'icons.' . $icon" />
                                </span>
                                <span class="flex-1 font-medium">{{ $label }}</span>
                                @if ($badge)
                                    <span class="badge badge-warning">{{ $badge }}</span>
                                @endif
                                @if ($count !== null)
                                    <span class="text-foreground-muted tabular-nums">{{ $count }}</span>
                                @endif
                                <x-icons.chevron class="text-foreground-muted size-4 shrink-0" direction="right" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach
    </div>
@endsection
