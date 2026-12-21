@props([
    'id',
    'title',
    'confirm' => 'Confirm',
    'action' => null,
    'reason' => false,
    'reasonError' => null,
    'reasonLabel' => 'Moderation reason',
])

<dialog id="{{ $id }}" aria-labelledby="{{ $id }}-title"
    aria-describedby="{{ $id }}-description"
    class="card text-foreground backdrop:bg-background/75 m-auto w-[calc(100%-2rem)] max-w-sm p-6 shadow-lg">
    <h2 id="{{ $id }}-title" class="text-lg font-semibold">{{ $title }}</h2>
    <p id="{{ $id }}-description" class="text-foreground-muted mt-2 text-sm">{{ $slot }}</p>
    @if ($reason)
        <label for="{{ $id }}-reason" class="mt-4 block text-sm font-medium">{{ $reasonLabel }}</label>
        @php($previousReason = $reasonError ? old('reason') : null)
        <textarea id="{{ $id }}-reason" name="reason" @class(['input mt-1 w-full', 'border-destructive' => $reasonError]) rows="2" maxlength="1000"
            required
            @if ($reasonError) aria-invalid="true" aria-describedby="{{ $id }}-reason-error" @endif>{{ is_string($previousReason) ? $previousReason : '' }}</textarea>
        @if ($reasonError)
            <x-alert type="error" id="{{ $id }}-reason-error"
                class="mt-2 p-2 text-sm">{{ $reasonError }}</x-alert>
        @endif
    @endif
    <div class="mt-5 flex flex-wrap justify-end gap-2">
        <button class="btn" type="button" commandfor="{{ $id }}" command="close">Cancel</button>
        @if ($action)
            <button class="btn btn-destructive" type="submit" formaction="{{ $action }}"
                @if (!$reason) formnovalidate @endif>{{ $confirm }}</button>
        @else
            <button class="btn btn-primary" type="button" commandfor="{{ $id }}" command="close"
                value="accepted">{{ $confirm }}</button>
        @endif
    </div>
</dialog>
@if ($reasonError)
    <script>
        document.currentScript.previousElementSibling.showModal();
    </script>
@endif
