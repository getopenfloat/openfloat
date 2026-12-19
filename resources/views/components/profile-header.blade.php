@props(['user', 'headingId'])

<div class="flex flex-wrap items-center gap-6">
    <div class="flex min-w-0 flex-1 basis-64 items-center gap-4 sm:gap-6">
        <x-avatar class="size-24 shrink-0 text-3xl" :user="$user" />
        <div class="min-w-0 flex-1">
            <h1 class="break-words text-3xl font-bold" id="{{ $headingId }}">{{ $heading ?? $user->display_name }}
            </h1>
            {{ $metadata }}
        </div>
    </div>
    {{ $actions ?? '' }}
</div>
