@props(['menu' => false])

<button
    {{ $attributes->class(['btn', 'btn-ghost', 'btn-sm', 'w-full justify-start gap-2' => $menu, 'btn-square' => !$menu]) }}
    type="button" data-theme-toggle>
    <x-icons.sun class="size-5 dark:hidden" />
    <x-icons.moon class="hidden size-5 dark:block" />
    <span @class(['lg:sr-only' => !$menu])>{{ $menu ? 'Switch theme' : 'Toggle theme' }}</span>
</button>
