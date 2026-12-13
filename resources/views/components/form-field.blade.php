@props(['name', 'label', 'errors', 'type' => 'text', 'value' => null])

<div class="flex flex-col gap-2">
    <label class="text-sm font-medium" for="{{ $name }}">{{ $label }}</label>
    <div class="relative">
        <input {{ $attributes->class(['input w-full', 'border-destructive' => $errors->has($name)]) }}
            id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
            value="{{ is_scalar($value) ? $value : '' }}"
            @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror>
        {{ $slot }}
    </div>
    @error($name)
        <x-alert type="error" id="{{ $name }}-error" class="p-2 text-sm">{{ $message }}</x-alert>
    @enderror
</div>
