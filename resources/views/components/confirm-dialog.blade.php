@props([
    'id',
    'title',
    'confirm' => 'Confirm',
    'action' => null,
    'reason' => false,
    'reasonLabel' => 'Moderation reason',
])

<dialog id="{{ $id }}" aria-labelledby="{{ $id }}-title"
    aria-describedby="{{ $id }}-description"
    class="border-border bg-card text-foreground backdrop:bg-background/75 m-auto w-[calc(100%-2rem)] max-w-sm rounded-xl border p-6 shadow-lg">
    <h2 id="{{ $id }}-title" class="text-lg font-semibold">{{ $title }}</h2>
    <p id="{{ $id }}-description" class="text-foreground-muted mt-2 text-sm">{{ $slot }}</p>
    @if ($reason)
        <label for="{{ $id }}-reason" class="mt-4 block text-sm font-medium">{{ $reasonLabel }}</label>
        <textarea id="{{ $id }}-reason" name="reason" class="input mt-1 w-full" rows="2" required></textarea>
    @endif
    <div class="mt-5 flex flex-wrap justify-end gap-2">
        <button class="btn btn-secondary" type="button" data-close-dialog autofocus>Cancel</button>
        @if ($action)
            <button class="btn bg-destructive text-destructive-foreground hover:bg-destructive/90" type="submit"
                formaction="{{ $action }}"
                @if (!$reason) formnovalidate @endif>{{ $confirm }}</button>
        @else
            <button class="btn btn-primary" type="button" data-close-dialog="accepted">{{ $confirm }}</button>
        @endif
    </div>
</dialog>
