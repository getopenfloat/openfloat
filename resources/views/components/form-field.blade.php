@props(['name', 'label', 'type' => 'text'])

<div class="flex flex-col gap-2">
    <label class="text-sm font-medium" for="{{ $name }}">{{ $label }}</label>
    <input {{ $attributes->class(['input', 'border-destructive' => $errors->has($name)]) }} id="{{ $name }}"
        name="{{ $name }}" type="{{ $type }}">
    @error($name)
        <x-alert type="error" id="{{ $name }}-error" class="p-2 text-sm">{{ $message }}</x-alert>
    @enderror
</div>
