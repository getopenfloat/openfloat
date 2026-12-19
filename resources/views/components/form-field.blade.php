@props(['name', 'label', 'errors', 'type' => 'text', 'value' => null, 'id' => null, 'hint' => null, 'tip' => null])

@php
    $id ??= $name;
    $error = $errors->first($name);
    $isPassword = $type === 'password';
    $describedBy = collect([
        $attributes->get('aria-describedby'),
        $hint ? $id . '-hint' : null,
        $error ? $id . '-error' : null,
    ])
        ->filter()
        ->unique()
        ->implode(' ');
@endphp

<div class="flex flex-col gap-2">
    @if ($tip)
        <x-help-tip :text="$tip"><label class="text-sm font-medium"
                for="{{ $id }}">{{ $label }}</label></x-help-tip>
    @else
        <label class="text-sm font-medium" for="{{ $id }}">{{ $label }}</label>
    @endif
    <div class="relative">
        <input
            {{ $attributes->except('aria-describedby')->class(['input w-full', 'pr-14' => $isPassword, 'border-destructive' => $error]) }}
            id="{{ $id }}" name="{{ $name }}" type="{{ $type }}"
            value="{{ is_scalar($value) ? $value : '' }}" @if ($error) aria-invalid="true" @endif
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif>
        @if ($isPassword)
            <label
                class="btn btn-ghost has-focus-visible:outline has-focus-visible:outline-primary absolute inset-y-0 right-0 w-14"
                hidden>
                <input type="checkbox"
                    class="peer absolute inset-0 size-full cursor-pointer appearance-none outline-none"
                    data-password-toggle="{{ $id }}"
                    aria-label="{{ $name === 'password_confirmation' ? 'Show password confirmation' : 'Show ' . strtolower($label) }}">
                <x-icons.eye class="size-5 peer-checked:hidden" />
                <x-icons.eye class="text-primary hidden size-5 peer-checked:block" :slashed="true" />
            </label>
        @endif
        {{ $slot }}
    </div>
    @if ($hint)
        <p class="text-foreground-muted text-xs" id="{{ $id }}-hint">{{ $hint }}</p>
    @endif
    @if ($error)
        <x-alert type="error" id="{{ $id }}-error" class="p-2 text-sm">{{ $error }}</x-alert>
    @endif
</div>
