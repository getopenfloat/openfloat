@extends('layouts.app')

@section('title', 'Contact | OpenFloat')

@section('content')
    <article class="guide max-w-3xl">
        <h1 class="text-3xl font-bold sm:text-4xl">Contact</h1>
        <p>OpenFloat is run by LBAW group 2621. Send any of us an email and we will get back to you.</p>

        <ul class="mt-8 grid gap-4 sm:grid-cols-2">
            @foreach ([
                'Rodrigo Fernandes Teixeira' => 'up202404802@up.pt',
                'Rodrigo Martins Dias' => 'up202404130@up.pt',
                'Viacheslav-Illia Detsyk' => 'up202412740@up.pt',
                'Pedro Miguel Malhão de Meireles' => 'up202306104@up.pt',
            ] as $name => $email)
                <li class="border-border bg-card rounded-xl border p-5">
                    <div class="font-semibold">{{ $name }}</div>
                    <a class="text-foreground-muted hover:text-foreground mt-1 block text-sm underline"
                        href="mailto:{{ $email }}">{{ $email }}</a>
                </li>
            @endforeach
        </ul>
    </article>
@endsection
