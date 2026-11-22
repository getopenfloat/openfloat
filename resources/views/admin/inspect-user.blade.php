@use('App\Enums\ListingKind')
@use('App\Enums\SpecialVariant')

@extends('layouts.admin')

@section('title', $user->display_name . ' | Administration')

@section('content')
    <a class="btn btn-secondary btn-sm" href="{{ route('admin.users', $listParams) }}">Back to Users</a>
    <section class="my-6" aria-labelledby="user-name">
        <x-profile-header :user="$user" heading-id="user-name">
            <x-slot:heading>
                {{ $user->display_name }}
                <span class="text-foreground-muted text-sm font-normal">#{{ $user->id }}</span>
            </x-slot:heading>
            <x-slot:metadata>
                <div class="mt-2">
                    <x-account-state-pill :state="$user->state" />
                    <span class="text-foreground/70 text-sm">User since: {{ $user->created_at->format('F Y') }}</span>
                </div>
            </x-slot:metadata>
        </x-profile-header>
    </section>

    <x-table-extended title="Inventory" :paginator="$instances" :columns="['Item', 'Condition', 'Listing status']" empty="This inventory is empty.">
        @foreach ($instances as $instance)
            @php
                $variant = $instance->variant;
                $name = $instance->currentSnapshot?->observed_name ?? $variant->item->name;
                $image = $variant->image ?: $variant->item->image;
                $listing = $instance->inventoryListing;
            @endphp
            <x-table-compact.row>
                <x-table-compact.cell>
                    <div class="flex items-center gap-3">
                        @if ($image)
                            <img class="size-12 shrink-0 object-contain" src="{{ $image }}" alt=""
                                loading="lazy" width="48" height="48">
                        @endif
                        <div>
                            <div class="font-medium">{{ $name }}</div>
                            <div class="text-foreground-muted text-xs">
                                @if ($variant->edition !== SpecialVariant::Normal)
                                    {{ $variant->edition->label() }} ·
                                @endif
                                Instance #{{ $instance->id }}
                            </div>
                        </div>
                    </div>
                </x-table-compact.cell>
                <x-table-compact.cell>
                    @if ($instance->float_value !== null)
                        <div>{{ $instance->exterior()->label() }}</div>
                        <div class="text-foreground-muted text-xs">Float {{ $instance->float_value }}</div>
                    @endif
                    @if ($instance->pattern_seed !== null)
                        <div class="text-foreground-muted text-xs">Seed {{ $instance->pattern_seed }}</div>
                    @elseif ($instance->float_value === null)
                        —
                    @endif
                </x-table-compact.cell>
                <x-table-compact.cell>
                    <div>{{ $listing ? ucfirst($listing->state->value) : 'Not listed' }}</div>
                    @if ($listing)
                        <div class="text-foreground-muted text-xs">
                            {{ $listing->kind->label() }}
                            @if ($listing->price !== null)
                                ·
                                {{ $listing->kind === ListingKind::Auction ? 'Starting bid ' : '' }}{{ $listing->price }}
                                credits
                            @endif
                        </div>
                    @endif
                </x-table-compact.cell>
            </x-table-compact.row>
        @endforeach
    </x-table-extended>
@endsection
