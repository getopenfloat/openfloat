@extends('layouts.app')

@section('title', 'OpenFloat, an open-source CS2 marketplace')

@section('content')
    <div class="grid items-center gap-10 py-12 lg:grid-cols-2 lg:gap-16 lg:pb-16 lg:pt-24">
        <div>
            <h1 class="leading-15 text-4xl font-bold sm:text-5xl">
                Here you <span class="text-rotate text-primary duration-6000">
                    <span>
                        <span>Auction</span>
                        <span>Trade</span>
                        <span>Manage</span>
                        <span>Buy</span>
                        <span>Sell</span>
                    </span>
                </span>
                <br>
                your CS2 skins.
            </h1>
            <p class="text-foreground-muted mt-5 text-lg">An open-source marketplace for Counter-Strike 2 items.
                Shop safely, while knowing everything you need about the skin and seller.</p>
            <form class="mt-7 flex gap-2" action="{{ route('market') }}" method="GET">
                <input class="input max-w-86 w-full" name="query" type="search"
                    placeholder="Search skins, knives, stickers..." maxlength="100">
                <button class="btn btn-primary" type="submit">Search</button>
            </form>
            <div class="mt-3 flex flex-wrap gap-2">
                @foreach ($categories as $category)
                    <a class="btn btn-secondary btn-sm rounded-full"
                        href="{{ route('market', ['category' => $category->code]) }}">{{ $category->name }}</a>
                @endforeach
            </div>
            {{-- <div class="mt-5 flex flex-wrap gap-3">
                <a class="btn btn-primary" href="{{ route('market') }}">Browse market</a>
                <a class="btn btn-secondary" href="{{ route('skin-guide') }}">How skins
                    work</a>
            </div> --}}
        </div>
        <div class="flex flex-col items-center px-6 py-10">
            @if ($featuredListing)
                <div class="relative w-full max-w-80">
                    <div class="hover-3d w-full">
                        <x-item-card :listing="$featuredListing" />
                        @for ($i = 0; $i < 8; $i++)
                            <a href="{{ route('listings.show', $featuredListing) }}" aria-hidden="true" tabindex="-1"></a>
                        @endfor
                    </div>
                    <img class="-rotate-15 pointer-events-none absolute -right-8 -top-14 z-10 w-28"
                        src="{{ asset('images/skin-guide/chameleon-inspecting.webp') }}" width="320" height="320"
                        alt="Chameleon inspecting the featured skin">
                </div>
            @else
                <div class="bg-card flex h-72 w-full max-w-80 items-center justify-center rounded-xl shadow">
                    <p class="px-6 text-center">No current weapon sales happening</p>
                </div>
            @endif
        </div>
    </div>

    <section class="mt-20">
        <h2 class="text-2xl font-bold">What you can do</h2>
        <div class="mt-6 grid gap-4 md:grid-cols-2">
            <div class="bg-card flex flex-col rounded-xl p-6 shadow md:row-span-2">
                <h3 class="text-lg font-semibold">One market for every CS2 item</h3>
                <p class="text-foreground-muted mt-2 text-sm">Skins, knives, gloves, stickers, charms, cases and agents, all
                    in one place.</p>
                <img class="my-8 w-full flex-1 object-contain" src="{{ asset('images/skin-guide/case-hardened-661.webp') }}"
                    width="1440" height="419" alt="Case Hardened skin" loading="lazy">
                <a class="text-sm font-semibold underline" href="{{ route('market') }}">Start shopping</a>
            </div>

            <div class="bg-card rounded-xl p-6 shadow">
                <h3 class="text-lg font-semibold">See exactly what you get</h3>
                <p class="text-foreground-muted mt-2 text-sm">Each listing shows the float, pattern seed and stickers of
                    that exact skin.</p>
                <div class="mt-5 text-sm">
                    <x-wear-bar :float="0.0921" />
                    <div class="mt-2 flex justify-between">
                        <span>0.0921 <span class="text-foreground-muted">Minimal Wear</span></span>
                        <span>#661</span>
                    </div>
                </div>
            </div>

            <div class="bg-card rounded-xl p-6 shadow">
                <h3 class="text-lg font-semibold">Bid or buy now</h3>
                <p class="text-foreground-muted mt-2 text-sm">Pay the asking price or join an auction. A bid in the last 15
                    minutes adds 30 more minutes, so no sniping!</p>
                <div class="border-border mt-5 flex items-center justify-between rounded-lg border px-3 py-2 text-sm">
                    <span><span class="text-foreground-muted">Leading bid</span> <strong><x-credit amount="140.00"
                                icon="text-primary" /></strong></span>
                    <span class="text-primary font-semibold">+30 min</span>
                </div>
            </div>

            <div
                class="bg-primary/10 flex flex-col items-start gap-3 rounded-xl p-6 sm:flex-row sm:items-center sm:justify-between md:col-span-2">
                <div>
                    <h3 class="text-lg font-semibold">New to skins?</h3>
                    <p class="text-foreground-muted mt-2 text-sm">Learn what float, pattern seeds and stickers mean, and why
                        they change the price.</p>
                </div>
                <a class="btn btn-primary btn-sm" href="{{ route('skin-guide') }}">Read the skin
                    guide</a>
            </div>
        </div>
    </section>

    <section class="mt-28 grid gap-6 lg:grid-cols-3 lg:gap-16">
        <div>
            <h2 class="text-2xl font-bold">How OpenFloat works</h2>
            <p class="text-foreground-muted mt-2 text-sm">Short answers about credit, buying, auctions and selling.</p>
        </div>
        <div class="relative mt-14 flex flex-col gap-3 lg:col-span-2 lg:mt-0">
            <img class="pointer-events-none absolute -top-20 right-0 w-24"
                src="{{ asset('images/chameleon-questioning.webp') }}" width="384" height="384" loading="lazy"
                alt="Chameleon holding a question mark">
            <x-accordion title="Can I sell items for real money?" name="landing-faq" open>
                <p>No. OpenFloat uses <strong class="text-primary">test credit</strong>. Spend what you earn on other
                    items within the platform. You cannot withdraw cash or transfer items to Steam.</p>
            </x-accordion>
            <x-accordion title="Do I need a Steam account?" name="landing-faq">
                <p>No. Sign up with email and password. You can add catalogue items to your inventory without
                    connecting Steam.</p>
            </x-accordion>
            <x-accordion title="How do I buy an item?" name="landing-faq">
                <p>Pay the asking price on a fixed-price listing, or bid in an auction. You just need enough
                    available credit to cover it.</p>
            </x-accordion>
            <x-accordion title="How do auctions work?" name="landing-faq">
                <p>Highest bid wins when the timer ends. Any bid in the last 15 minutes <strong>adds 30 minutes to the
                        deadline.</strong> While you're the highest bidder, your credit stays reserved; if you're outbid,
                    it becomes available again.</p>
            </x-accordion>
            <x-accordion title="When will I receive my item?" name="landing-faq">
                <p>As soon as the sale completes. The item goes to your OpenFloat inventory, and the seller receives
                    the credit automatically.</p>
            </x-accordion>
            <x-accordion title="How do I sell an item?" name="landing-faq">
                <p>Pick an item from your inventory and list it at a fixed price or start an auction. <strong>No
                        listing or sale fees.</strong></p>
            </x-accordion>
        </div>
    </section>
@endsection
