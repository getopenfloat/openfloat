@extends('layouts.app')

@section('title', 'System design - OpenFloat')

@php
    // Colour tokens from resources/css/app.css. Class names are written out in full so Tailwind generates them.
    $colors = [
        ['name' => 'background', 'class' => 'bg-background'],
        ['name' => 'card', 'class' => 'bg-card'],
        ['name' => 'border', 'class' => 'bg-border'],
        ['name' => 'input', 'class' => 'bg-input'],
        ['name' => 'foreground', 'class' => 'bg-foreground'],
        ['name' => 'primary', 'class' => 'bg-primary'],
        ['name' => 'primary-foreground', 'class' => 'bg-primary-foreground'],
        ['name' => 'info', 'class' => 'bg-info'],
        ['name' => 'info-foreground', 'class' => 'bg-info-foreground'],
        ['name' => 'success', 'class' => 'bg-success'],
        ['name' => 'success-foreground', 'class' => 'bg-success-foreground'],
        ['name' => 'destructive', 'class' => 'bg-destructive'],
        ['name' => 'destructive-foreground', 'class' => 'bg-destructive-foreground'],
    ];

    // Text styles as they are used across the pages.
    $typography = [
        [
            'name' => 'display · text-4xl sm:text-5xl bold',
            'class' => 'text-4xl font-bold sm:text-5xl',
            'sample' => 'Buy, sell and auction CS2 items.',
        ],
        [
            'name' => 'heading · text-2xl semibold',
            'class' => 'text-2xl font-semibold',
            'sample' => 'How OpenFloat works',
        ],
        ['name' => 'subheading · text-lg semibold', 'class' => 'text-lg font-semibold', 'sample' => 'Pending reports'],
        [
            'name' => 'lead · text-lg',
            'class' => 'text-lg',
            'sample' => 'Browse listings, place bids and manage your inventory in one place.',
        ],
        ['name' => 'body · text-base', 'class' => 'text-base', 'sample' => 'The highest bid wins when the timer ends.'],
        ['name' => 'small · text-sm', 'class' => 'text-sm', 'sample' => 'At least 8 characters.'],
        [
            'name' => 'muted · text-sm text-foreground/70',
            'class' => 'text-foreground/70 text-sm',
            'sample' => 'No reports are awaiting review.',
        ],
        ['name' => 'caption · text-xs', 'class' => 'text-xs', 'sample' => '© OpenFloat'],
        ['name' => 'numbers · tabular-nums', 'class' => 'text-xl font-bold tabular-nums', 'sample' => '1,234.50 credits'],
    ];

    // Show form-field's error state: put a demo message in the shared error bag (nothing on this page submits a form).
    $errors->put(
        'default',
        new \Illuminate\Support\MessageBag(['demo_email_invalid' => 'Enter a valid email address.']),
    );

    // remote-popover needs a URL that returns HTML; use a real listing's bid history when one exists.
    $demoListing = \App\Models\Listing::query()->first();
@endphp

@section('content')
    <p class="text-primary font-mono text-xs font-semibold uppercase tracking-wider">System design</p>
    <h1 class="mt-2 text-2xl font-semibold">Tokens and base components</h1>
    <p class="text-foreground/70 mt-2 text-sm">
        Tokens live in <code class="font-mono">resources/css/app.css</code> and components in
        <code class="font-mono">resources/views/components</code>.
    </p>

    {{-- Colours --}}
    <section class="mt-12" aria-labelledby="colors-title">
        <h2 id="colors-title" class="text-xl font-semibold">Colours</h2>
        <ul class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
            @foreach ($colors as $color)
                <li>
                    <div class="{{ $color['class'] }} border-border h-14 rounded-lg border"></div>
                    <p class="mt-2 font-mono text-xs uppercase">{{ $color['name'] }}</p>
                </li>
            @endforeach
        </ul>
    </section>

    {{-- Typography --}}
    <section class="mt-12" aria-labelledby="typography-title">
        <h2 id="typography-title" class="text-xl font-semibold">Typography</h2>
        <p class="text-foreground/70 mt-1 text-sm">Geist, from <code class="font-mono">resources/fonts</code>.</p>
        <dl class="mt-4 space-y-5">
            @foreach ($typography as $style)
                <div class="grid items-baseline gap-1 sm:grid-cols-[16rem_1fr] sm:gap-6">
                    <dt class="text-foreground/70 font-mono text-xs uppercase">{{ $style['name'] }}</dt>
                    <dd class="{{ $style['class'] }} min-w-0">{{ $style['sample'] }}</dd>
                </div>
            @endforeach
        </dl>
    </section>

    {{-- Buttons --}}
    <section class="mt-12" aria-labelledby="buttons-title">
        <h2 id="buttons-title" class="text-xl font-semibold">Buttons</h2>
        <div class="mt-4 space-y-4">
            <div class="flex flex-wrap items-center gap-3">
                <button class="btn btn-primary" type="button">Place bid</button>
                <button class="btn" type="button">Cancel</button>
                <button class="btn btn-ghost" type="button">Ghost</button>
                <button class="btn btn-primary" type="button" disabled>Disabled</button>
                <button class="btn" type="button" disabled>Disabled</button>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <button class="btn btn-primary btn-sm" type="button">Small</button>
                <button class="btn btn-primary btn-xs" type="button">Extra small</button>
                <button class="btn btn-ghost btn-sm btn-square" type="button" aria-label="Notifications">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9" />
                        <path d="M10 21h4" />
                    </svg>
                </button>
            </div>
            <p class="text-foreground/70 font-mono text-xs uppercase">btn · btn-primary · btn-ghost · btn-sm · btn-xs ·
                btn-square</p>
        </div>
    </section>

    {{-- Fields --}}
    <section class="mt-12" aria-labelledby="fields-title">
        <h2 id="fields-title" class="text-xl font-semibold">Fields</h2>
        <div class="mt-4 grid gap-6 md:grid-cols-2">
            <x-form-field name="demo_name" label="Display name" placeholder="The name other users will see" />
            <x-form-field name="demo_email_invalid" label="Email" type="email" value="name@example"
                aria-describedby="demo_email_invalid-error" />
            <x-form-field name="demo_disabled" label="Disabled" placeholder="Not editable" disabled />
            <div class="flex flex-col gap-2">
                <label class="text-sm font-medium" for="demo_select">Category</label>
                <select class="input" id="demo_select">
                    <option>Choose a category</option>
                    <option>Knives</option>
                    <option>Stickers</option>
                </select>
            </div>
        </div>
        <p class="text-foreground/70 mt-4 font-mono text-xs uppercase">&lt;x-form-field&gt; · input</p>

        <div class="mt-8">
            <x-form-fieldset legend="Sign in">
                <x-form-field name="demo_fieldset_email" label="Email" type="email" placeholder="you@example.com" />
                <x-form-field name="demo_fieldset_password" label="Password" type="password" placeholder="Your password" />
                <button class="btn btn-primary mt-2" type="button">Sign in</button>
            </x-form-fieldset>
            <p class="text-foreground/70 mt-4 text-center font-mono text-xs uppercase">&lt;x-form-fieldset&gt;</p>
        </div>
    </section>

    {{-- Cards --}}
    <section class="mt-12" aria-labelledby="cards-title">
        <h2 id="cards-title" class="text-xl font-semibold">Cards</h2>
        <div class="mt-4 grid gap-6 md:grid-cols-2">
            <div>
                <div class="border-border bg-card rounded-xl border p-5">
                    <h3 class="font-semibold">Listing summary</h3>
                    <p class="text-foreground/70 mt-1 text-sm">Default card surface.</p>
                    <p class="mt-4 text-sm">Kind: Auction</p>
                    <p class="text-sm">Ends: in 2 days</p>
                </div>
                <p class="text-foreground/70 mt-2 font-mono text-xs uppercase">rounded-xl border bg-card p-5</p>
            </div>
            <div>
                <div class="space-y-3">
                    <x-accordion title="What can I trade?" name="demo-faq" open>
                        <p>Skins, knives, gloves, stickers, charms and other CS2 items.</p>
                    </x-accordion>
                    <x-accordion title="How do auctions work?" name="demo-faq">
                        <p>The highest bid wins when the timer ends.</p>
                    </x-accordion>
                </div>
                <p class="text-foreground/70 mt-2 font-mono text-xs uppercase">&lt;x-accordion&gt;</p>
            </div>
        </div>
    </section>

    {{-- Tables --}}
    <section class="mt-12" aria-labelledby="tables-title">
        <h2 id="tables-title" class="text-xl font-semibold">Tables</h2>
        <div class="mt-4 grid gap-6 xl:grid-cols-2">
            <div>
                <x-table-compact title="Latest bids" :columns="['Bidder', 'Amount', 'When']">
                    <x-slot:action>
                        <button class="btn btn-ghost btn-sm" type="button">See all</button>
                    </x-slot:action>
                    <x-table-compact.row>
                        <x-table-compact.cell>
                            <p class="font-medium">Clara</p>
                            <p class="mt-1 opacity-70">Leading bid</p>
                        </x-table-compact.cell>
                        <x-table-compact.cell class="tabular-nums" nowrap>50.00 credits</x-table-compact.cell>
                        <x-table-compact.cell nowrap>2 minutes ago</x-table-compact.cell>
                    </x-table-compact.row>
                    <x-table-compact.row>
                        <x-table-compact.cell>
                            <p class="font-medium">Rui</p>
                            <p class="mt-1 opacity-70">Outbid</p>
                        </x-table-compact.cell>
                        <x-table-compact.cell class="tabular-nums" nowrap>45.00 credits</x-table-compact.cell>
                        <x-table-compact.cell nowrap>1 hour ago</x-table-compact.cell>
                    </x-table-compact.row>
                </x-table-compact>
                <p class="text-foreground/70 mt-2 font-mono text-xs uppercase">&lt;x-table-compact&gt; · .row · .cell</p>
            </div>
            <div>
                <x-table-compact title="Empty state" :columns="['Listing', 'Reported']" empty="No reports are awaiting review." />
                <p class="text-foreground/70 mt-2 font-mono text-xs uppercase">empty="…"</p>
            </div>
        </div>
    </section>

    {{-- Messages --}}
    <section class="mt-12" aria-labelledby="messages-title">
        <h2 id="messages-title" class="text-xl font-semibold">Messages</h2>
        <div class="mt-4 space-y-3">
            <x-alert type="error">We couldn't find a listing with that number.</x-alert>
            <x-alert type="success">Listing created. It is now visible on the market.</x-alert>
            <x-alert type="info">Bids in the last 15 minutes extend the auction.</x-alert>
        </div>
        <p class="text-foreground/70 mt-2 font-mono text-xs uppercase">&lt;x-alert type="error | success | info"&gt;</p>
    </section>

    {{-- Overlays --}}
    <section class="mt-12" aria-labelledby="overlays-title">
        <h2 id="overlays-title" class="text-xl font-semibold">Tooltips and popovers</h2>
        <div class="mt-4 flex flex-wrap items-center gap-8">
            <div>
                <span class="tooltip underline decoration-dotted underline-offset-4" data-tip="Float value"
                    tabindex="0">0.0712</span>
                <p class="text-foreground/70 mt-2 font-mono text-xs uppercase">tooltip · data-tip</p>
            </div>
            @if ($demoListing)
                <div>
                    <x-remote-popover :url="route('listings.bids', $demoListing)" id="demo-popover" label="Bid history">
                        <x-slot:trigger>Bid history</x-slot:trigger>
                    </x-remote-popover>
                    <p class="text-foreground/70 mt-2 font-mono text-xs uppercase">&lt;x-remote-popover&gt;</p>
                </div>
            @endif
        </div>
    </section>
@endsection
