@extends('layouts.app')

@section('title', 'Contact | OpenFloat')

@section('content')
    <article class="guide max-w-3xl">
        <h1 class="text-3xl font-bold sm:text-4xl">Contact</h1>
        <p>OpenFloat is run by LBAW group 2621. Send any of us an email and we will get back to you.</p>

        <ul class="mt-8 grid gap-4 sm:grid-cols-2">
            @foreach ([['Rodrigo Fernandes Teixeira', 'up202404802@up.pt', 'teixeiraa05'], ['Rodrigo Martins Dias', 'up202404130@up.pt', 'rodrgds'], ['Viacheslav-Illia Detsyk', 'up202412740@up.pt', 'slavik-ua'], ['Pedro Miguel Malhão de Meireles', 'up202306104@up.pt', 'PedroMeireles1033']] as [$name, $email, $github])
                <li class="border-border bg-card rounded-xl border p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div class="font-semibold">{{ $name }}</div>
                        <a class="text-foreground-muted hover:text-foreground shrink-0"
                            href="https://github.com/{{ $github }}" target="_blank" rel="noopener noreferrer"
                            aria-label="GitHub profile of {{ $name }}" title="GitHub profile">
                            {{-- GitHub mark from https://simpleicons.org/?q=github --}}
                            <x-icons.github class="size-5 fill-current" />
                        </a>
                    </div>
                    <a class="text-foreground-muted hover:text-foreground mt-1 block text-sm underline"
                        href="mailto:{{ $email }}">{{ $email }}</a>
                </li>
            @endforeach
        </ul>
    </article>
@endsection
