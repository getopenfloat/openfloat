@extends('layouts.app')

@section('title', 'OpenFloat, an open-source CS2 marketplace')

@section('content')
    <h1 class="text-4xl font-bold sm:text-5xl">Buy, sell and auction CS2 items.</h1>

    <p class="mt-6 text-lg">
        OpenFloat is a marketplace for Counter-Strike 2 items. Browse listings,
        place bids and manage your inventory in one place.
    </p>

    <div class="mt-8 flex flex-wrap items-center gap-3">
        @guest
            <a class="btn btn-primary" href="{{ route('register') }}">Create an account</a>
            <a class="btn btn-outline hover:border-current" href="{{ route('login') }}">Sign in</a>
        @endguest

        @auth
            <p>
                Signed in as <strong>{{ Auth::user()->display_name }}</strong>.
            </p>
        @endauth
    </div>

    {{-- Start work on the item cards --}}
    <div class="mt-12 grid gap-3 sm:grid-cols-2 sm:gap-4 md:grid-cols-3 lg:grid-cols-4">
        {{-- An item --}}
        @php($floatMin = 0.0)
        @php($floatMax = 1.0)
        @php($float = 0.27127239254)
        @php($isStatTrak = true)
        <div class="card bg-base-100 shadow">
            <div class="card-body px-4 py-5">
                <h2 class="text-lg font-bold leading-3">AK-47 | Redline</h2>
                <p>
                    @if ($isStatTrak)
                        <span class="tooltip" data-tip="This skin tracks its kills">StatTrak™</span>
                    @endif
                    <span class="tooltip text-base-content/60" data-tip="Float range">Field-Tested</span>
                </p>
                {{-- squre for the image --}}
                <div class="h-42 bg-base-300"></div>

                <div class="flex flex-wrap gap-3 justify-between items-center">
                    <p class="text-xl font-bold tabular-nums">35.67 <span class="text-sm font-normal">$</span></p>
                    <a class="btn btn-soft btn-xs">Place bid</a>
                </div>

                <div class="relative h-2 tooltip" data-tip="Float range: {{ $floatMin }} to {{ $floatMax }}">
                    <div class="h-full overflow-hidden rounded-full">
                        <div class="flex h-full"
                            style="clip-path: inset(0 {{ (1 - $floatMax) * 100 }}% 0 {{ $floatMin * 100 }}%)">
                            <div class="w-[7%] bg-green-500" title="Factory New"></div>
                            <div class="w-[8%] bg-lime-500" title="Minimal Wear"></div>
                            <div class="w-[23%] bg-yellow-400" title="Field-Tested"></div>
                            <div class="w-[7%] bg-orange-500" title="Well-Worn"></div>
                            <div class="w-[55%] bg-red-500" title="Battle-Scarred"></div>
                        </div>
                    </div>

                    <div class="absolute top-1/2 h-3 w-1 -translate-x-1/2 -translate-y-1/2 rounded-full bg-base-content ring-2 ring-base-100"
                        style="left: {{ $float * 100 }}%"></div>
                </div>

                <div class="flex justify-between flex-wrap gap-3 items-center">
                    <span class="tooltip" data-tip="Float value">{{ $float }}</span>
                    <a class="tooltip" data-tip="Pattern seed" href="/">523</a>
                </div>

                <div class="flex justify-between flex-wrap gap-3 items-center -mt-1">
                    <p>3 bids</p>
                    <div class="weapon-countdown countdown tooltip tabular-nums"
                        data-tip="Time until the winner of the auction is decided">
                        <span style="--value:10;" aria-live="polite" aria-label="10">10</span>
                        :
                        <span style="--value:24; --digits: 2;" aria-live="polite" aria-label="24">24</span>
                        :
                        <span style="--value:13; --digits: 2;" aria-live="polite" aria-label="13">13</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
