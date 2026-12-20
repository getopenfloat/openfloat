@use('Illuminate\Support\Str')

@extends('layouts.app')

@section('title', $user->display_name . ' | OpenFloat')
@section('og_title', $user->display_name . ' on OpenFloat')
@section('og_type', 'profile')

@section('content')
    <section class="mb-12" aria-labelledby="profile-name">
        <x-profile-header :user="$user" heading-id="profile-name">
            <x-slot:metadata>
                <p class="text-foreground/60 mt-2 text-sm">Joined {{ $user->created_at->format('F Y') }}</p>
            </x-slot:metadata>
            <x-slot:actions>
                @can('update', $user)
                    <a class="btn" href="{{ route('profile.edit') }}">Edit
                        profile</a>
                @endcan
            </x-slot:actions>
        </x-profile-header>
        @if ($user->biography)
            <p class="mt-6 whitespace-pre-line break-words">{{ $user->biography }}</p>
        @endif
    </section>

    <section class="mb-12" aria-labelledby="listings-heading">
        <h2 class="mb-6 text-2xl font-bold" id="listings-heading">Active listings</h2>
        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($listings as $listing)
                <x-item-card :listing="$listing" />
            @empty
                <p class="text-foreground/60">No active listings.</p>
            @endforelse
        </div>
        <div class="mt-6">{{ $listings->links() }}</div>
    </section>

    <section aria-labelledby="ratings-heading">
        <h2 class="text-2xl font-bold" id="ratings-heading">Seller ratings</h2>
        @if ($ratingCount)
            <p class="mb-6 mt-2">{{ number_format($averageRating, 1) }}/5 · {{ $ratingCount }}
                {{ Str::plural('rating', $ratingCount) }}</p>
        @endif
        <div class="space-y-4">
            @forelse ($ratings as $rating)
                <article class="bg-card rounded-xl p-5 shadow">
                    <div class="flex flex-wrap items-center gap-3">
                        <h3 class="font-semibold"><a class="hover:underline"
                                href="{{ route('profile.show', $rating->purchase->buyer) }}">{{ $rating->purchase->buyer->display_name }}</a>
                        </h3>
                        <span>{{ $rating->score }}/5</span>
                        <time class="text-foreground/60 text-sm" data-local-time="date"
                            datetime="{{ $rating->created_at->toIso8601String() }}">{{ $rating->created_at->format('j M Y') }}</time>
                    </div>
                    @if ($rating->redacted_at)
                        <p class="text-foreground/60 mt-3">Comment removed.</p>
                    @elseif ($rating->comment)
                        <p class="mt-3 whitespace-pre-line break-words">{{ $rating->comment }}</p>
                    @endif
                </article>
            @empty
                <p class="text-foreground/60 mt-4">No ratings yet.</p>
            @endforelse
        </div>
        <div class="mt-6">{{ $ratings->links() }}</div>
    </section>
@endsection
