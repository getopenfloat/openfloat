@extends('layouts.app')

@use('App\Enums\AccountState')
@use('App\Enums\Exterior')
@use('App\Enums\ListingState')
@use('App\Enums\ReportState')
@use('Illuminate\Support\MessageBag')
@use('Illuminate\Support\ViewErrorBag')

@section('title', 'Design system | OpenFloat')

@section('content')
    @php
        $sections = [
            'Colours',
            'Typography',
            'Buttons',
            'Forms',
            'Authentication',
            'Feedback',
            'Overlays',
            'Marketplace',
            'Admin',
            'Icons',
        ];
        $palettes = [
            'Surfaces' => ['background', 'card', 'border', 'input', 'foreground-muted', 'foreground'],
            'Primary' => ['primary', 'primary-hover', 'primary-active', 'primary-foreground'],
            'Secondary' => ['secondary', 'secondary-hover', 'secondary-active', 'secondary-foreground'],
            'Feedback' => ['info', 'success', 'destructive'],
        ];
        $styles = [
            ['text-4xl font-bold', 'Find your next skin'],
            ['text-2xl font-semibold', 'Featured auctions'],
            ['text-lg font-bold', 'Listing details'],
            ['text-base', 'Browse items on the market.'],
            ['text-sm font-medium', 'Starting price'],
            ['text-xs text-foreground-muted', 'Updated 2 minutes ago'],
        ];
        $fieldErrors = (new ViewErrorBag())->put(
            'default',
            new MessageBag(['demo_email' => 'Enter a valid email address.']),
        );
    @endphp

    <div class="grid items-start gap-8 lg:grid-cols-[11rem_minmax(0,1fr)] lg:gap-12">
        <nav aria-label="Design system sections" class="lg:sticky lg:top-8">
            <div class="flex flex-wrap gap-1 lg:flex-col lg:gap-0">
                @foreach ($sections as $section)
                    <a class="text-foreground-muted hover:bg-secondary hover:text-foreground flex items-center gap-3 rounded-lg px-2 py-2 text-sm font-medium"
                        href="#{{ strtolower($section) }}">
                        <span
                            class="text-foreground-muted hidden font-mono text-xs lg:inline">{{ sprintf('%02d', $loop->iteration) }}</span>
                        {{ $section }}
                    </a>
                @endforeach
            </div>
            <div class="border-border mt-4 hidden border-t pt-4 lg:block">
                <x-theme-toggle menu />
            </div>
        </nav>

        <div
            class="divide-border min-w-0 divide-y [&>section>h2]:text-2xl [&>section>h2]:font-semibold [&>section]:space-y-5 [&>section]:py-9">
            <header class="pb-7">
                <h1 class="text-4xl font-bold tracking-tight sm:text-5xl">Design system</h1>
                <p class="text-foreground-muted mt-3">OpenFloat colour tokens, type styles and interactive Blade components.
                </p>
            </header>

            <section id="colours">
                <h2>Colours</h2>
                @foreach ($palettes as $label => $tokens)
                    <div class="grid gap-2 sm:grid-cols-[7rem_1fr] sm:gap-4">
                        <h3 class="text-sm font-medium sm:pt-4">{{ $label }}</h3>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($tokens as $token)
                                <div class="min-w-20 flex-1">
                                    <div class="border-foreground/10 grid h-14 place-items-center rounded-lg border font-semibold"
                                        style="background-color: var(--{{ $token }}); color: var(--{{ $token }}-foreground, var(--foreground))">
                                        @if ($label === 'Feedback')
                                            <span aria-hidden="true">Aa</span>
                                        @endif
                                    </div>
                                    <code class="mt-1.5 block break-words text-xs">{{ $token }}</code>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </section>

            <section id="typography">
                <h2>Typography</h2>
                <div class="border-border bg-card divide-border divide-y rounded-xl border px-5">
                    @foreach ($styles as [$classes, $example])
                        <div class="grid items-center gap-2 py-4 sm:grid-cols-[1fr_12rem]">
                            <p class="{{ $classes }}">{{ $example }}</p>
                            <code class="text-foreground-muted text-xs">{{ $classes }}</code>
                        </div>
                    @endforeach
                </div>
                <p class="text-foreground-muted text-sm">Barlow · Regular 400 · Medium 500 · Semibold 600 · Bold 700</p>
            </section>

            <section id="buttons">
                <h2>Buttons</h2>
                <div class="border-border bg-card space-y-5 rounded-xl border p-5">
                    @foreach (['Default', 'Disabled'] as $state)
                        <div class="flex flex-wrap items-center gap-3">
                            <span class="text-foreground-muted w-full text-sm sm:w-20">{{ $state }}</span>
                            @foreach (['Primary' => 'btn-primary', 'Secondary' => '', 'Destructive' => 'btn-destructive', 'Ghost' => 'btn-ghost'] as $label => $variant)
                                <button @class(['btn', $variant]) type="button"
                                    @disabled($state === 'Disabled')>{{ $label }}</button>
                            @endforeach
                        </div>
                    @endforeach
                    <div class="flex flex-wrap items-center gap-3">
                        <span class="text-foreground-muted w-full text-sm sm:w-20">Sizes</span>
                        <button class="btn btn-primary" type="button"><x-icons.plus class="size-5" /> Create
                            listing</button>
                        <button class="btn btn-sm" type="button">Small</button>
                        <button class="btn btn-xs" type="button">Extra small</button>
                        <button class="btn btn-square" type="button" aria-label="Favourite"><x-icons.heart
                                class="size-4" /></button>
                    </div>
                </div>
            </section>

            <section id="forms">
                <h2>Forms</h2>
                <div class="grid items-start gap-6 md:grid-cols-2">
                    <div class="space-y-4">
                        <x-form-field name="demo_name" label="Display name" placeholder="Your public name" />
                        <x-form-field name="demo_email" label="Email" type="email" value="ada@" :errors="$fieldErrors" />
                        <x-form-field name="demo_disabled" label="Disabled" value="OpenFloat" disabled />
                        <x-admin.filter-field id="demo_state" label="Account state" type="select">
                            @foreach (AccountState::cases() as $state)
                                <option>{{ ucfirst($state->value) }}</option>
                            @endforeach
                        </x-admin.filter-field>
                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" class="accent-primary size-4"
                                checked> Follow auction</label>
                        <div class="bg-card rounded-lg p-2">
                            <fieldset class="segmented">
                                <legend class="sr-only">Search mode</legend>
                                <label><input type="radio" name="mode" checked>Full text</label>
                                <label><input type="radio" name="mode">Exact name</label>
                            </fieldset>
                        </div>
                    </div>
                    <x-form-fieldset legend="Create listing" heading="h3">
                        <x-listing-fields :listing="$listing" />
                        <button class="btn btn-primary mt-4" type="button" commandfor="demo-confirm"
                            command="show-modal">Preview</button>
                    </x-form-fieldset>
                </div>
            </section>

            <section id="authentication">
                <h2>Authentication</h2>
                <div class="card grid items-center gap-6 p-5 md:grid-cols-2">
                    <div class="space-y-4">
                        <a class="block w-fit" href="{{ route('landing') }}" aria-label="OpenFloat home">
                            <x-logo />
                        </a>
                        <div class="flex flex-wrap gap-x-5 gap-y-2">
                            <a class="text-primary text-sm font-semibold hover:underline" href="{{ route('login') }}">Sign
                                in</a>
                            <a class="text-primary text-sm font-semibold hover:underline"
                                href="{{ route('register') }}">Register</a>
                            <a class="text-primary text-sm font-semibold hover:underline"
                                href="{{ route('password.request') }}">Forgot password?</a>
                        </div>
                    </div>
                    <x-form-field name="demo_password" label="Sample password" type="password" value="OpenFloat demo"
                        autocomplete="off" readonly />
                </div>
            </section>

            <section id="feedback">
                <h2>Feedback</h2>
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-alert type="success">Your listing is now visible.</x-alert>
                    <x-alert type="error">This listing is no longer available.</x-alert>
                    <x-alert type="info">You’re following this auction.</x-alert>
                    <x-alert type="warning">This auction ends in five minutes.</x-alert>
                </div>
                <x-accordion title="How do I follow an auction?" open>
                    Select the heart on an auction card to follow it.
                </x-accordion>
                <x-accordion title="Where can I see my bids?">
                    Open your account menu and select your bids.
                </x-accordion>
            </section>

            <section id="overlays">
                <h2>Overlays</h2>
                <div class="flex flex-wrap items-center gap-4">
                    <button class="btn btn-primary btn-sm" type="button" commandfor="demo-confirm"
                        command="show-modal">Open
                        dialog</button>
                    <x-confirm-dialog id="demo-confirm" title="Publish this listing?" confirm="Publish">
                        This is a preview. Confirming closes the dialog without publishing anything.
                    </x-confirm-dialog>
                    <x-dropdown id="demo-dropdown" class="absolute left-0 z-10 w-36">
                        <x-slot:trigger>Jump to <x-icons.chevron class="size-4" /></x-slot:trigger>
                        @foreach (['Colours', 'Forms', 'Authentication', 'Icons'] as $target)
                            <a class="hover:bg-secondary block rounded-lg px-4 py-2 text-sm"
                                href="#{{ strtolower($target) }}">{{ $target }}</a>
                        @endforeach
                    </x-dropdown>
                    <button type="button" class="btn btn-sm tooltip tooltip-end"
                        data-tip="Hover or focus">Tooltip</button>
                    @if ($auctionId)
                        <x-remote-popover :url="route('listings.bids', $auctionId)" id="demo-bids" label="Bid history">
                            <x-slot:trigger>Live bid history</x-slot:trigger>
                        </x-remote-popover>
                    @endif
                </div>
            </section>

            <section id="marketplace">
                <h2>Marketplace</h2>
                <div class="grid items-start gap-5 md:grid-cols-2">
                    <x-item-card :listing="$listing" :linked="false" />
                    <div class="grid gap-5">
                        <x-panel title="Auction">
                            <div class="mt-4 space-y-3">
                                <x-listing.price :listing="$auction" detailed />
                                <x-listing.auction-details :listing="$auction" />
                            </div>
                        </x-panel>
                        <x-panel title="Wear">
                            <div class="mt-4 space-y-3">
                                @foreach (Exterior::cases() as $exterior)
                                    <div class="grid grid-cols-[7rem_1fr] items-center gap-2 text-sm">
                                        <span>{{ $exterior->label() }}</span>
                                        <x-wear-bar :float="($exterior->minFloat() + $exterior->maxFloat()) / 2" />
                                    </div>
                                @endforeach
                            </div>
                        </x-panel>
                    </div>
                </div>
            </section>

            <section id="admin">
                <h2>Admin</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-admin.card label="Active users" :value="12450" compact :trend="['percentage' => 8.2]" />
                    <x-admin.card label="Credits traded" :value="3860" credit :trend="['percentage' => -2.4]" />
                </div>
                <x-admin.table-compact title="State pills" :columns="['Resource', 'States']">
                    @foreach (['Account' => AccountState::cases(), 'Listing' => ListingState::cases(), 'Report' => ReportState::cases()] as $resource => $states)
                        <x-admin.table-compact.row>
                            <x-admin.table-compact.cell>{{ $resource }}</x-admin.table-compact.cell>
                            <x-admin.table-compact.cell>
                                <div class="flex flex-wrap gap-2">
                                    @foreach ($states as $state)
                                        <x-admin.state-pill :state="$state" />
                                    @endforeach
                                </div>
                            </x-admin.table-compact.cell>
                        </x-admin.table-compact.row>
                    @endforeach
                </x-admin.table-compact>
                <x-admin.table-compact title="Pending reports" :columns="['Listing', 'Reason', 'Reported']"
                    empty="No reports are awaiting review." />
            </section>

            <section id="icons">
                <h2>Icons</h2>
                <ul class="grid grid-cols-2 gap-2 sm:grid-cols-4 md:grid-cols-5">
                    @foreach ($icons as $icon)
                        <li class="bg-card border-border flex flex-col items-center gap-3 rounded-xl border py-5">
                            <x-dynamic-component :component="'icons.' . $icon" class="size-6" />
                            <code class="text-foreground-muted text-xs">{{ $icon }}</code>
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>
    </div>
@endsection
