@props(['listing' => null, 'isAuction' => false, 'required' => true])

<x-form-field name="title" label="Title" :value="old('title', $listing?->title)" maxlength="250" :required="$required" />
<x-form-field name="price" :label="$isAuction ? 'Starting bid (credits)' : 'Selling price (credits)'" type="number" :value="old('price', $listing?->price)" min="0.01" max="9999999999.99"
    step="0.01" :required="$required" />

{{ $slot }}

<div class="flex flex-col gap-2">
    <label class="text-sm font-medium" for="description">Description (optional)</label>
    <textarea class="input @error('description') border-destructive @enderror" id="description" name="description"
        rows="5">{{ is_scalar(old('description', $listing?->description)) ? old('description', $listing?->description) : '' }}</textarea>
    @error('description')
        <x-alert type="error">{{ $message }}</x-alert>
    @enderror
</div>
