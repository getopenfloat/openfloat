@extends('layouts.admin')

@use('App\Enums\AccountState')
@use('App\Enums\Exterior')
@use('App\Enums\ListingState')
@use('App\Enums\ReportState')

@section('title', 'Design | OpenFloat')

@section('content')
    <h1 class="sr-only">Design</h1>
    <div class="grid gap-6 lg:grid-cols-2">
        <x-panel id="colours" title="Colours">
            <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                @foreach (['background', 'card', 'border', 'input', 'foreground', 'foreground-muted', 'primary', 'primary-hover', 'primary-active', 'primary-foreground', 'secondary', 'secondary-hover', 'secondary-active', 'secondary-foreground', 'info', 'success', 'destructive'] as $token)
                    <li class="text-xs">
                        <div class="border-foreground/10 mb-1 h-7 rounded-lg border"
                            style="background: var(--{{ $token }})"></div>
                        <code class="break-words">{{ $token }}</code>
                    </li>
                @endforeach
            </ul>
        </x-panel>

        <x-panel id="typography" title="Typography" description="Barlow · Regular, Medium, Semibold and Bold">
            <div class="space-y-4">
                <p class="text-4xl font-bold">Find your next skin</p>
                <p class="text-2xl font-semibold">Featured auctions</p>
                <p class="text-lg font-bold">Listing details</p>
                <p>Browse items on the market.</p>
                <p class="text-sm font-medium">Starting price</p>
                <p class="text-foreground-muted text-xs">Updated 2 minutes ago</p>
            </div>
        </x-panel>

        <x-panel id="buttons" title="Buttons">
            <div class="flex flex-wrap items-center gap-3">
                <button class="btn btn-primary"><x-icons.plus class="size-4" /> Create listing</button>
                <button class="btn">Secondary</button>
                <button class="btn btn-destructive">Delete</button>
                <button class="btn btn-ghost">Cancel</button>
                <button class="btn btn-primary" disabled>Disabled</button>
                <button class="btn btn-sm">Small</button>
                <button class="btn btn-xs">Extra small</button>
                <button class="btn btn-square" aria-label="Favourite"><x-icons.heart class="size-4" /></button>
            </div>
        </x-panel>

        <x-panel id="overlays" title="Overlays">
            <div class="flex flex-wrap items-center gap-3">
                <button class="btn" commandfor="demo-confirm" command="show-modal">Open dialog</button>
                <x-confirm-dialog id="demo-confirm" title="Publish this listing?" confirm="Publish">
                    This preview closes without publishing anything.
                </x-confirm-dialog>
                <x-dropdown id="demo-dropdown" class="absolute left-0 z-10 w-36">
                    <x-slot:trigger>Jump to <x-icons.chevron class="size-4" /></x-slot:trigger>
                    @foreach (['Colours', 'Forms', 'Marketplace', 'Admin', 'Icons'] as $target)
                        <a class="hover:bg-secondary block rounded-lg px-4 py-2 text-sm"
                            href="#{{ strtolower($target) }}">{{ $target }}</a>
                    @endforeach
                </x-dropdown>
                <button class="btn btn-sm tooltip tooltip-end" data-tip="Hover or focus">Tooltip</button>
            </div>
        </x-panel>

        <x-panel id="forms" title="Forms">
            <div class="grid gap-4">
                <x-listing-fields :listing="$listing" :is-auction="$listing?->isAuction()" />
                <x-admin.filter-field id="demo_state" label="Account state" type="select">
                    @foreach (AccountState::cases() as $state)
                        <option>{{ ucfirst($state->value) }}</option>
                    @endforeach
                </x-admin.filter-field>
                <fieldset class="segmented">
                    <legend class="sr-only">Search mode</legend>
                    <label><input type="radio" name="mode" checked>Full text</label>
                    <label><input type="radio" name="mode">Exact name</label>
                </fieldset>
                <button class="btn btn-primary" commandfor="demo-confirm" command="show-modal">Preview listing</button>
            </div>
        </x-panel>

        <div class="grid gap-6">
            <x-panel id="authentication" title="Authentication">
                <div class="grid gap-4">
                    <x-form-field name="demo_email" label="Email" type="email" placeholder="you@example.com" />
                    <x-form-field name="demo_password" label="Password" type="password" value="OpenFloat demo"
                        autocomplete="off" readonly />
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" class="accent-primary size-4"
                            checked> Remember me</label>
                </div>
            </x-panel>
            <x-panel id="feedback" title="Feedback">
                <div class="grid gap-3">
                    <x-alert type="success">Your listing is now visible.</x-alert>
                    <x-alert type="error">This listing is no longer available.</x-alert>
                    <x-alert type="info">You’re following this auction.</x-alert>
                    <x-alert type="warning">This auction ends in five minutes.</x-alert>
                    <x-accordion title="How do I follow an auction?">Select the heart on an auction card.</x-accordion>
                </div>
            </x-panel>
        </div>

        <section id="marketplace" class="grid content-start gap-4">
            <h2 class="text-lg font-bold">Marketplace</h2>
            @if ($listing)
                <x-item-display :instance="$listing->snapshot->instance" :snapshot="$listing->snapshot">
                    <x-listing.price :listing="$listing" detailed />
                    <x-listing.auction-details :listing="$listing" />
                    @if ($listing->isAuction())
                        <x-remote-popover :url="route('listings.bids', $listing)" id="demo-bids" label="Bid history">
                            <x-slot:trigger>Live bid history</x-slot:trigger>
                        </x-remote-popover>
                    @endif
                </x-item-display>
            @else
                <x-empty-state title="No active listings" image="empty-watchlist" />
            @endif
        </section>

        <section id="admin" class="grid content-start gap-4">
            <h2 class="text-lg font-bold">Admin</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-admin.card label="Active users" :value="12450" compact :trend="['percentage' => 8.2]" />
                <x-admin.card label="Credits traded" :value="3860" credit :trend="['percentage' => -2.4]" />
            </div>
            <x-admin.table-compact title="Pending reports" :columns="['Listing', 'Reason', 'Reported']" empty="No reports are awaiting review." />
            <x-panel title="States">
                @foreach ([AccountState::cases(), ListingState::cases(), ReportState::cases()] as $states)
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach ($states as $state)
                            <x-admin.state-pill :state="$state" />
                        @endforeach
                    </div>
                @endforeach
            </x-panel>
            <x-panel title="Wear">
                @foreach (Exterior::cases() as $wear)
                    <div class="grid grid-cols-[7rem_1fr] items-center gap-2 text-sm">
                        {{ $wear->label() }}
                        <x-wear-bar :float="($wear->minFloat() + $wear->maxFloat()) / 2" />
                    </div>
                @endforeach
            </x-panel>
        </section>

        <x-panel id="icons" title="Icons" class="lg:col-span-2">
            <ul class="grid grid-cols-2 gap-4 sm:grid-cols-4 lg:grid-cols-6">
                @foreach ($icons as $icon)
                    <li class="grid justify-items-center gap-2 py-2">
                        <x-dynamic-component :component="'icons.' . $icon" class="size-6" />
                        <code class="text-foreground-muted text-xs">{{ $icon }}</code>
                    </li>
                @endforeach
            </ul>
        </x-panel>
    </div>
@endsection
