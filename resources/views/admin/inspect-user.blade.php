@use('App\Enums\AccountState')
@use('App\Enums\ListingKind')
@use('App\Enums\SpecialVariant')

@extends('layouts.admin')

@section('title', $user->display_name . ' | Administration')

@section('content')
    <div class="flex flex-wrap gap-2">
        <a class="btn btn-secondary btn-sm" href="{{ route('admin.users', $listParams) }}">Back to Users</a>
        @if (!$editing && $user->state !== AccountState::Closed)
            <a class="btn btn-primary btn-sm" href="{{ route('admin.users.edit', $params) }}" data-admin-edit-link>
                Manage User
            </a>
        @endif
        @if (!$editing && $user->hasExpiredInvitation())
            <form method="POST" action="{{ route('admin.users.reinvite', $user) }}">
                @csrf
                <button class="btn btn-secondary btn-sm" type="submit">Re-invite user</button>
            </form>
        @endif
    </div>

    @include('admin.partials.user-header')

    <div data-admin-edit-panel>
        @if ($editing)
            @include('admin.partials.user-edit-form')
        @else
            @error('account')
                <x-alert type="error" class="mb-6">{{ $message }}</x-alert>
            @enderror
        @endif
    </div>

    <x-admin.table-extended title="Inventory" :paginator="$instances" :columns="['Item', 'Condition', 'Listing status']" empty="This inventory is empty.">
        @foreach ($instances as $instance)
            @php
                $variant = $instance->variant;
                $name = $instance->currentSnapshot?->observed_name ?? $variant->item->name;
                $image = $variant->image ?: $variant->item->image;
                $listing = $instance->inventoryListing;
            @endphp
            <x-admin.table-compact.row>
                <x-admin.table-compact.cell>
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
                </x-admin.table-compact.cell>
                <x-admin.table-compact.cell>
                    @if ($instance->float_value !== null)
                        <div>{{ $instance->exterior()->label() }}</div>
                        <div class="text-foreground-muted text-xs">Float {{ $instance->float_value }}</div>
                    @endif
                    @if ($instance->pattern_seed !== null)
                        <div class="text-foreground-muted text-xs">Seed {{ $instance->pattern_seed }}</div>
                    @elseif ($instance->float_value === null)
                        —
                    @endif
                </x-admin.table-compact.cell>
                <x-admin.table-compact.cell>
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
                </x-admin.table-compact.cell>
            </x-admin.table-compact.row>
        @endforeach
    </x-admin.table-extended>
@endsection
