{{-- A user's profile picture, or the first letter of their name. Size it with classes, e.g. class="size-14 text-xl". --}}
@use('Illuminate\Support\Str')

@props(['user'])

@if ($user->hasProfilePicture())
    <img {{ $attributes->class('shrink-0 rounded-full object-cover') }} src="{{ $user->picture }}" alt="">
@else
    <span
        {{ $attributes->class('bg-primary/15 text-primary flex shrink-0 items-center justify-center rounded-full font-bold') }}
        aria-hidden="true">{{ Str::upper(Str::substr($user->display_name, 0, 1)) }}</span>
@endif
