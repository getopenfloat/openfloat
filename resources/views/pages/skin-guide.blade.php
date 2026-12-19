@use('App\Enums\Exterior')

@extends('layouts.app')

@section('title', 'Skin guide | OpenFloat')

@section('content')
    <div class="flex gap-12">
        {{-- Table of contents (only on large screens!) --}}
        <nav class="hidden w-40 lg:block" aria-label="On this page">
            <div class="sticky top-8 text-sm">
                <p class="text-foreground-muted mb-3 font-semibold">On this page</p>
                <ul class="space-y-2">
                    @foreach ([
            'float' => 'Float and wear',
            'pattern' => 'Pattern seed',
            'attachments' => 'Stickers and charms',
            'rarity' => 'Rarity and editions',
            'listings' => 'Reading a listing',
        ] as $id => $title)
                        <li><a class="text-foreground-muted hover:text-foreground"
                                href="#{{ $id }}">{{ $title }}</a></li>
                    @endforeach
                </ul>
            </div>
        </nav>

        <article class="guide min-w-0 max-w-3xl">
            <h1 class="text-3xl font-bold sm:text-4xl">How CS2 skins work</h1>
            <p>Two of the same skin can look VERY different and sell for COMPLETELY different prices. This
                page explains why, and what the numbers on our listings mean! For initial context: skins are purely
                cosmetic: they never change how a weapon actually performs in-game.</p>

            {{-- Key terms --}}
            <div class="card mt-8 p-5 text-sm">
                <div class="font-semibold">Key terms</div>
                <dl class="mt-3 grid gap-x-8 gap-y-3 sm:grid-cols-2">
                    @foreach ([
            'Float' => 'A number from 0 to 1. Lower means less worn.',
            'Exterior' => 'A name for a specific float range, like Factory New.',
            'Pattern seed' => 'A number from 0 to 1000 that places the texture.',
            'Attachments' => 'Stickers, charms and patches added to an item.',
            'Rarity' => 'How rare a skin is in its case or collection.',
            'Edition' => 'Normal, StatTrak or Souvenir. Each is priced separately.',
        ] as $label => $meaning)
                        <div>
                            <dt>{{ $label }}</dt>
                            <dd>{{ $meaning }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>

            {{-- Float and wear --}}
            <h2 id="float">Float and wear</h2>
            <p>Every skin has a <strong>float</strong> between 0 and 1 that
                sets how worn/used it looks. Lower is cleaner, and
                cleaner usually costs more. A common misconception is that the skin gets more worn with time - it doesn't.
                The float is fixed when the item is created and NEVER changes.</p>

            <figure class="relative mt-6 rounded-xl bg-[#0c2d38]">
                <img class="-rotate-15 pointer-events-none absolute hidden w-16 sm:-top-8 sm:right-0 sm:block sm:w-40 xl:-right-8"
                    src="{{ asset('images/skin-guide/chameleon-inspecting.webp') }}" width="320" height="320"
                    alt="" aria-hidden="true">
                <img class="w-full rounded-t-xl" src="{{ asset('images/skin-guide/wear-comparison.webp') }}" width="1440"
                    height="960"
                    alt="Five AK-47 Vulcan skins, from a clean Factory New finish to a heavily scratched Battle-Scarred finish.">
                <figcaption class="px-5 pb-4 text-xs text-white/80">AK-47 | Vulcan in all five exteriors.</figcaption>
            </figure>

            <p>The float range is split into five <strong>exteriors</strong>:</p>
            <x-wear-bar class="mt-4" />
            <ul class="mt-3 text-sm">
                @foreach (Exterior::cases() as $exterior)
                    <li class="wear-row">
                        <span><span class="dot {{ $exterior->color() }} mr-2"></span>{{ $exterior->label() }}</span>
                        <span>{{ $exterior->floatRange() }}</span>
                    </li>
                @endforeach
            </ul>

            <h3>Float caps</h3>
            <p>Each skin has its own minimum and maximum float, set by Valve. A skin capped at 0.10 to 0.70 can never be
                Factory New. On OpenFloat, the wear bar on a listing is cut to the skin's actual valid range. Most skins,
                though, have their float ranged from 0 to 1.</p>

            <h3>Extreme floats</h3>
            <p>Some collectors pay a LOT more for a float very close to the skin's minimum or maximum, such as
                0.0000001[...] on a min float 0 skin.</p>

            <h3>More wear is not always worse</h3>
            <p>Wear can shift colours too. The AWP | Medusa turns greener with more wear, and some collectors like that look
                better which increases their value.</p>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <figure class="guide-figure">
                    <img class="p-4" src="{{ asset('images/skin-guide/medusa-low-wear.webp') }}" width="1200"
                        height="229" loading="lazy" alt="Low-wear AWP Medusa with a darker blue finish.">
                    <figcaption>Low wear: darker blue</figcaption>
                </figure>
                <figure class="guide-figure">
                    <img class="p-4" src="{{ asset('images/skin-guide/medusa-high-wear.webp') }}" width="1200"
                        height="224" loading="lazy" alt="High-wear AWP Medusa with a greener finish.">
                    <figcaption>High wear: greener</figcaption>
                </figure>
            </div>

            {{-- Pattern seed --}}
            <h2 id="pattern">Pattern seed</h2>
            <p>Many skins are <strong>pattern-based</strong>, meaning they are picked from a random place of a large
                texture. The
                <strong>pattern seed</strong>, a
                number
                from 0 to 1000, decides which part of the texture shows up in a given skin. The same seed on the same skin
                always gives the
                same result (but of course it can be more or less worn and look more or less clean). On some skins the
                difference is tiny and doesn't really matter; on others it is HUGE.
            </p>
            <div class="mt-6 grid items-start gap-4 sm:grid-cols-3">
                <figure class="guide-figure">
                    <img class="aspect-square object-cover"
                        src="{{ asset('images/skin-guide/case-hardened-texture.webp') }}" width="800" height="800"
                        loading="lazy" alt="Case Hardened source texture.">
                    <figcaption>Case Hardened texture (<a class="underline" href="https://pattern.wiki/">pattern.wiki</a>)
                    </figcaption>
                </figure>
                <div class="grid gap-4 sm:col-span-2">
                    <figure class="guide-figure">
                        <img class="p-4" src="{{ asset('images/skin-guide/case-hardened-661.webp') }}" width="1440"
                            height="419" loading="lazy"
                            alt="AK-47 Case Hardened pattern 661 with a broad blue area across the top.">
                        <figcaption>Seed #661: blue receiver (known as the <strong>scar pattern</strong>)</figcaption>
                    </figure>
                    <figure class="guide-figure">
                        <img class="p-4" src="{{ asset('images/skin-guide/case-hardened-standard.webp') }}"
                            width="960" height="273" loading="lazy"
                            alt="A more typical AK-47 Case Hardened with mostly gold.">
                        <figcaption>Typical seed: mostly gold</figcaption>
                    </figure>
                </div>
            </div>
            <p>A normal Minimal Wear AK-47 | Case Hardened sells for about €200. Pattern seed #661, the most well-known and
                expensive pattern seed in AK Case Hardened skins (known as the <strong>scar pattern</strong>) can sell for
                tens of thousands. Same skin, same/similar wear, but a different seed. <strong>Blue gems</strong> are other
                Case Hardened skins that have mostly blue in them and are categorized into <strong>Tiers</strong> (<a
                    href="https://steamcommunity.com/sharedfiles/filedetails/?id=2941982575" class="underline">usually
                    1-3</a>), which also bump their value up by a TON.
            </p>

            {{-- Stickers and charms --}}
            <h2 id="attachments">Stickers and charms</h2>
            <div class="grid items-start gap-6 sm:grid-cols-5">
                <div class="sm:col-span-2">
                    <p>A weapon can hold <strong>up to five stickers</strong>. Players overlap and rotate them to build
                        designs called <strong>crafts</strong>. Scraping a sticker wears it down and can reveal new
                        shapes/ways to design around it;
                        scrape too far and it is gone.</p>
                    <p>Once applied, a sticker cannot be taken off and reused. It usually adds only part of its own price
                        to the value of the weapon (depending on the sticker this could range from 1% to 15%).</p>
                    <p><strong>Charms</strong> hang from the weapon. They can be detached and reused and are a new addition
                        to the game. They have their own seeds (100000) which usually change their color slightly, and there
                        are also static charms where it doesn't matter.</p>
                    <p><strong>Patches</strong> are like stickers but for agent skins (the player character skins). Removing
                        one destroys it.</p>
                </div>
                <figure class="guide-figure mt-4 sm:col-span-3">
                    <img src="{{ asset('images/skin-guide/sticker-crafts.webp') }}" width="1080" height="1344"
                        loading="lazy" alt="Three sticker craft examples.">
                    <figcaption>Sticker craft examples</figcaption>
                </figure>
            </div>

            {{-- Rarity and editions --}}
            <h2 id="rarity">Rarity and editions</h2>
            <p>Skins come from cases and collections. Each skin has a <strong>rarity</strong>, from Consumer Grade up to
                Covert. Knives and gloves are rarer still. Opening a case needs a key and gives a random item.</p>
            <figure class="guide-figure mt-6">
                <img src="{{ asset('images/skin-guide/case-opening.webp') }}" width="1200" height="675" loading="lazy"
                    alt="Counter-Strike Chroma Case opening screen.">
                <figcaption>Chroma Case and its possible contents</figcaption>
            </figure>
            <p>The same skin also comes in different <strong>editions</strong>. <strong>StatTrak</strong> count kills.
                <strong>Souvenir</strong> come from tournament packages. Each edition has its own price. StatTrak knives
                usually cost less but StatTrak weapons usually cost more. It's a 10% chance of a given skin coming up
                StatTrak.
            </p>
            <p>In the end, prices follow supply and demand. A skin that stops dropping gets scarcer, but it only gets
                pricier if people want it.</p>

            {{-- Reading a listing --}}
            <h2 id="listings">Reading a listing</h2>
            <p>Every listing on OpenFloat looks something like this:</p>
            <img class="mt-4 w-full rounded-xl" src="{{ asset('images/skin-guide/listing-explained.webp') }}"
                width="1440" height="1340" loading="lazy"
                alt="StatTrak AWP Asiimov auction with 5 days and 3 hours left. Labels identify the follow heart, charm, two stickers and 30% wear on the second sticker. The name colour shows rarity. The edition and Battle-Scarred exterior appear below. The current bid is 255 credits. The underlined bid count opens the history of both bids. The wear bar marks a float of 0.6293, with pattern seed #720 below.">

            <div class="bg-primary/10 mt-8 flex flex-col gap-4 rounded-xl p-5 text-sm sm:flex-row sm:items-center">
                <div class="flex-1">Want to get into skins? OpenFloat uses <strong>test credit</strong>, not real money; so
                    you can experiment without any consequences!</div>
                <a class="btn btn-primary btn-sm" href="{{ route('market') }}">Browse the market</a>
            </div>
        </article>
    </div>
@endsection
