@use('Illuminate\Support\Str')

@props(['user', 'headingId'])

<div class="flex flex-wrap items-center gap-6">
    <div class="flex min-w-0 flex-1 items-center gap-4 sm:gap-6">
        @if ($user->hasProfilePicture())
            <img class="block size-24 shrink-0 rounded-full object-cover" src="{{ $user->picture }}"
                alt="{{ $user->display_name }}'s profile picture" width="96" height="96">
        @else
            <div class="bg-card flex size-24 shrink-0 items-center justify-center rounded-full text-3xl font-bold"
                aria-hidden="true">
                {{ Str::upper(Str::substr($user->display_name, 0, 1)) }}
            </div>
        @endif
        <div class="min-w-0 flex-1">
            <h1 class="break-words text-3xl font-bold" id="{{ $headingId }}">{{ $heading ?? $user->display_name }}
            </h1>
            {{ $metadata }}
        </div>
    </div>
    {{ $actions ?? '' }}
</div>
