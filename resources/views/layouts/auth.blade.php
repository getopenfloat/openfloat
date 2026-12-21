@extends('layouts.app')

@section('navbar')
@endsection

@section('main')
    <main id="content" tabindex="-1" class="bg-background text-foreground grid min-h-dvh flex-1 md:grid-cols-[40%_1fr]">
        <div class="relative hidden after:absolute after:inset-0 after:bg-black/30 md:block" aria-hidden="true">
            <img class="absolute inset-0 size-full object-cover object-[60%_center]" src="{{ asset('images/ancient.webp') }}"
                alt="" width="2048" height="1152" loading="lazy">
            <div class="bg-linear-to-b/srgb from-background/15 to-background/65 absolute inset-0 via-transparent via-40%">
            </div>
        </div>
        <div class="flex min-w-0 items-center justify-center px-4 py-8 sm:px-6 lg:px-8">
            <section
                class="card w-full max-w-[30.625rem] rounded-[1.25rem] p-6 shadow-2xl sm:p-8 lg:px-10 dark:shadow-black/70">
                <a class="mb-7 block w-fit" href="{{ route('landing') }}" aria-label="OpenFloat home">
                    <x-logo />
                </a>
                <header class="mb-6">
                    <h1 class="sm:leading-12 text-3xl font-bold tracking-tight sm:text-[2.75rem]">@yield('heading')</h1>
                    @hasSection('description')
                        <p class="text-foreground-muted mt-2">@yield('description')</p>
                    @endif
                </header>
                @if (session('success'))
                    <x-alert type="success" class="mb-4">{{ session('success') }}</x-alert>
                @endif
                <div
                    class="[&_.input]:h-13.5 [&_.input]:bg-background [&_.btn-primary]:min-h-13.5 [&_.btn-primary]:text-base [&_.btn-primary]:font-bold [&_.input]:pl-4">
                    @yield('content')
                </div>
            </section>
        </div>
    </main>
@endsection

@section('footer')
@endsection
