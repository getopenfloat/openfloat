@use('App\Enums\AccountState')

<form class="border-border bg-card mb-6 flex flex-col gap-4 rounded-xl border p-5" method="POST"
    action="{{ route('admin.users.update', $params) }}" data-admin-user-edit-form
    data-saved-values="{{ json_encode($user->only(['display_name', 'email'])) }}">
    @csrf

    <h2 class="font-semibold">Edit account</h2>
    <div class="grid gap-4 sm:grid-cols-2">
        <x-form-field name="display_name" label="Display name" :value="old('display_name', $user->display_name)" maxlength="250" />
        <x-form-field name="email" label="Email" type="email" :value="old('email', $user->email)" maxlength="250" />
    </div>
    <x-form-field name="reason" label="Moderation reason" :value="old('reason')" required />

    @error('account')
        <x-alert type="error">{{ $message }}</x-alert>
    @enderror

    <p class="text-destructive text-sm" role="alert" data-admin-user-edit-error></p>

    <div class="flex flex-wrap gap-2">
        <div class="flex flex-wrap gap-2">
            <button class="btn btn-primary" type="submit" name="_method" value="PATCH">Save changes</button>
            <a class="btn btn-secondary" href="{{ route('admin.users.show', $params) }}">Cancel</a>
        </div>
        <div class="ml-auto flex flex-wrap justify-end gap-2">
            @if ($user->state === AccountState::Active)
                <button class="btn btn-ghost border-destructive text-destructive hover:bg-destructive/10 border"
                    type="submit" formaction="{{ route('admin.users.block', $params) }}" formnovalidate>
                    Block user
                </button>
            @else
                <button class="btn btn-secondary" type="submit"
                    formaction="{{ route('admin.users.unblock', $params) }}" formnovalidate>Unblock user</button>
            @endif
            <button class="btn bg-destructive text-destructive-foreground hover:bg-destructive/90" type="button"
                disabled data-admin-delete-user>
                Delete user
            </button>
        </div>
    </div>

    <dialog
        class="border-border bg-card text-foreground backdrop:bg-background/75 m-auto w-[calc(100%-2rem)] max-w-sm rounded-xl border p-6 shadow-lg"
        id="delete-user-dialog" aria-labelledby="delete-user-title" aria-describedby="delete-user-description">
        <h2 class="text-lg font-semibold" id="delete-user-title">Delete {{ $user->display_name }}?</h2>
        <p class="text-foreground-muted mt-2 text-sm" id="delete-user-description">
            This permanently removes their personal details and stops affected listings. Trading history is preserved.
        </p>
        <div class="mt-5 flex flex-wrap justify-end gap-2">
            <button class="btn btn-secondary" type="button" autofocus data-admin-cancel-delete>Cancel</button>
            <button class="btn bg-destructive text-destructive-foreground hover:bg-destructive/90" type="submit"
                formaction="{{ route('admin.users.close', $params) }}" formnovalidate>Confirm deletion</button>
        </div>
    </dialog>
</form>
