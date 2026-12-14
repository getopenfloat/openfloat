@props(['name' => 'password', 'label' => 'Password'])

<x-form-field :name="$name" :label="$label" type="password" class="pr-14" {{ $attributes }}>
    <label
        class="btn btn-ghost has-focus-visible:outline-2 has-focus-visible:outline-primary absolute inset-y-0 right-0 w-14"
        hidden>
        <input type="checkbox" class="peer sr-only" data-password-toggle="{{ $name }}"
            aria-label="{{ $name === 'password_confirmation' ? 'Show password confirmation' : 'Show password' }}">
        <x-icons.eye class="size-5 peer-checked:hidden" />
        <x-icons.eye class="text-primary hidden size-5 peer-checked:block" :slashed="true" />
    </label>
</x-form-field>
