@extends('layouts.app')

@section('title', 'OpenFloat, an open-source CS2 marketplace')

@section('content')
    <div class="grid items-center gap-12 py-4 lg:grid-cols-2">
        <div>
            <h1 class="text-4xl font-bold sm:text-5xl">Buy, sell and auction CS2 items.</h1>

            <p class="mt-6 text-lg">
                OpenFloat is a marketplace for Counter-Strike 2 items. Browse listings,
                place bids and manage your inventory in one place.
            </p>

            <a class="btn btn-primary mt-6" href="{{ route('market') }}">Browse market</a>
        </div>
        <div class="mx-auto w-full max-w-80">
            <x-item-card :listing="$featuredListing" />
        </div>
    </div>

    <section class="mx-auto mt-20 max-w-3xl">
        <h2 class="mb-6 text-2xl font-bold">How OpenFloat works</h2>
        <div class="space-y-3">
            <x-accordion title="What can I trade?" name="landing-faq" open>
                <p>Skins, knives, gloves, stickers, charms, cases, agents and other CS2 items.</p>
            </x-accordion>
            <x-accordion title="How do auctions work?" name="landing-faq">
                <p>The highest bid wins when the timer ends. A bid in the final 15 minutes extends the deadline
                    by 30 minutes.</p>
            </x-accordion>
            <x-accordion title="Can I buy without bidding?" name="landing-faq">
                <p>Yes. Buy-now listings let you purchase an item at its asking price.</p>
            </x-accordion>
            <x-accordion title="Do I need a Steam account?" name="landing-faq">
                <p>No. You can use OpenFloat with just an email address and password.</p>
            </x-accordion>
        </div>
    </section>
@endsection
