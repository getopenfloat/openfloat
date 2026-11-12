@extends('layouts.app')

@section('title', $user->display_name . ' | OpenFloat')

@section('content')
    <section class="mb-12" aria-labelledby="profile-name">
        <div class="flex flex-wrap items-center gap-6">
            <div class="flex min-w-0 flex-1 items-center gap-4 sm:gap-6">
                @if ($user->hasProfilePicture())
                    <img class="block size-24 shrink-0 rounded-full object-cover" src="{{ $user->picture }}"
                        alt="{{ $user->display_name }}'s profile picture" width="96" height="96"
                        referrerpolicy="no-referrer">
                @else
                    <div class="bg-card flex size-24 shrink-0 items-center justify-center rounded-full text-3xl font-bold"
                        aria-hidden="true">
                        {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($user->display_name, 0, 1)) }}
                    </div>
                @endif
                <div class="min-w-0 flex-1">
                    <h1 class="break-words text-3xl font-bold" id="profile-name">{{ $user->display_name }}</h1>
                    <p class="text-foreground/60 mt-2 text-sm">Joined {{ $user->created_at->format('F Y') }}</p>
                </div>
            </div>
            @if (auth()->id() === $user->id && $user->state === \App\Enums\AccountState::Active)
                <a class="btn border-border bg-card hover:bg-border border shadow-sm"
                    href="{{ route('profile.edit') }}">Edit profile</a>
            @endif
        </div>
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
                {{ \Illuminate\Support\Str::plural('rating', $ratingCount) }}</p>
        @endif
        <div class="space-y-4">
            @forelse ($ratings as $rating)
                <article class="bg-card rounded-xl p-5 shadow">
                    <div class="flex flex-wrap items-center gap-3">
                        <a class="font-semibold hover:underline"
                            href="{{ route('profile.show', $rating->purchase->buyer) }}">{{ $rating->purchase->buyer->display_name }}</a>
                        <span>{{ $rating->score }}/5</span>
                        <time class="text-foreground/60 text-sm"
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
