@use('App\Enums\AccountState')
@php($invited = $user->state === AccountState::Invited)

<x-admin.edit-form :action="route('admin.users.update', $params)" data-saved-values="{{ json_encode($user->only(['display_name', 'email'])) }}">

    <h2 class="font-semibold">Edit account</h2>
    <div class="grid gap-4 sm:grid-cols-2">
        <x-form-field name="display_name" label="Display name" :value="old('display_name', $user->display_name)" maxlength="250" data-edit-focus />
        <div class="space-y-2">
            <x-form-field name="email" label="Email" type="email" :value="$invited ? $user->email : old('email', $user->email)" maxlength="250" :disabled="$invited"
                class="disabled:bg-secondary/50 disabled:text-foreground-muted disabled:cursor-not-allowed" />
        </div>
    </div>
    <x-form-field name="reason" label="Moderation reason" :value="old('reason')" required />

    @error('account')
        <x-alert type="error">{{ $message }}</x-alert>
    @enderror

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
            @elseif ($user->state === AccountState::Blocked)
                <button class="btn btn-secondary" type="submit"
                    formaction="{{ route('admin.users.unblock', $params) }}" formnovalidate>Unblock user</button>
            @endif
            <button class="btn btn-destructive" type="button" data-open-dialog="delete-user-dialog"
                data-validate-field="reason">
                {{ $invited ? 'Cancel invitation' : 'Delete user' }}
            </button>
        </div>
    </div>

    <x-confirm-dialog id="delete-user-dialog" :title="$invited ? 'Cancel this invitation?' : 'Delete ' . $user->display_name . '?'" :confirm="$invited ? 'Cancel invitation' : 'Confirm deletion'" :action="route($invited ? 'admin.users.cancel-invitation' : 'admin.users.close', $params)">
        @if ($invited)
            This invalidates the password setup link and releases the email address for a new invitation.
        @else
            This permanently removes their personal details and stops affected listings. Trading history is preserved.
        @endif
    </x-confirm-dialog>
</x-admin.edit-form>
