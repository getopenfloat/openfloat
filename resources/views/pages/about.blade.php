@extends('layouts.app')

@section('title', 'About | OpenFloat')

@section('content')
    <article class="guide max-w-3xl">
        <h1 class="text-3xl font-bold sm:text-4xl">About OpenFloat</h1>
        <p>OpenFloat is an open-source marketplace for Counter-Strike 2 items. You can buy items at a fixed price, sell
            your own, or put them up for auction, and every listing shows the details collectors care about, like float,
            pattern seed and attachments.</p>

        <h2>The project</h2>
        <p>OpenFloat is being built for the Database and Web Applications Laboratory (LBAW) course, 2026/27, at FEUP and
            FCUP, University of Porto, by group 2621.</p>

        <h2>The team</h2>
        <ul class="text-foreground-muted mt-3 list-disc pl-5">
            @foreach (['Rodrigo Fernandes Teixeira', 'Rodrigo Martins Dias', 'Viacheslav-Illia Detsyk', 'Pedro Miguel Malhão de Meireles'] as $member)
                <li>{{ $member }}</li>
            @endforeach
        </ul>

        <p>Questions or feedback? <a class="text-foreground underline" href="{{ route('contact') }}">Contact us</a>.</p>
    </article>
@endsection
