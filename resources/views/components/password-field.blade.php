@props(['name' => 'password', 'label' => 'Password'])

<x-form-field :name="$name" :label="$label" type="password" class="pr-14" {{ $attributes }}>
    <button type="button" class="btn btn-ghost group absolute inset-y-0 right-0 w-14" data-password-toggle
        aria-controls="{{ $name }}"
        aria-label="{{ $name === 'password_confirmation' ? 'Show password confirmation' : 'Show password' }}"
        aria-pressed="false" hidden>
        <x-icons.eye class="size-5 group-aria-pressed:hidden" />
        <x-icons.eye class="hidden size-5 group-aria-pressed:block" :slashed="true" />
    </button>
</x-form-field>
