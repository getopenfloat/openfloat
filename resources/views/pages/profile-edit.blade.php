@extends('layouts.app')

@section('title', 'Edit profile | OpenFloat')

@section('content')
    @php
        $hasPicture = $user->hasProfilePicture();
        $hasPictureError = $errors->has('picture');
        $hasBiographyError = $errors->has('biography');
        $biography = old('biography', $user->biography);
    @endphp
    <form class="mx-auto max-w-xl" method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data"
        data-profile-edit data-unsaved-form
        data-saved-values="{{ json_encode($user->only(['display_name', 'biography'])) }}">
        @csrf
        @method('PATCH')

        <h1 class="mb-2 text-3xl font-bold">Edit profile</h1>
        <p class="text-foreground/60 mb-8">These details are public. Save your changes before previewing your profile.</p>

        <div class="flex flex-col gap-6">
            <x-form-field name="display_name" label="Display name" :value="old('display_name', $user->display_name)" autocomplete="nickname" required
                maxlength="250" />

            <div class="flex min-w-0 flex-col gap-2">
                <label class="text-sm font-medium" for="picture">Profile picture</label>
                <div @class([
                    'border-input bg-card',
                    'border-destructive' => $hasPictureError,
                    'flex flex-wrap items-center gap-3 rounded-lg border p-4',
                ])>
                    <input class="peer sr-only" id="picture" name="picture" type="file"
                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                        aria-describedby="picture-help picture-client-error{{ $hasPictureError ? ' picture-error' : '' }}"
                        @if ($hasPictureError) aria-invalid="true" @endif>
                    <img class="size-16 shrink-0 rounded-full object-cover" data-picture-preview
                        alt="Current profile picture" width="64" height="64"
                        @if ($hasPicture) src="{{ $user->picture }}" @else hidden @endif>
                    <label
                        class="btn btn-primary peer-focus-visible:outline-primary shrink-0 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2"
                        for="picture">
                        <x-icons.upload class="size-5" />
                        {{ $hasPicture ? 'Change picture' : 'Choose picture' }}
                    </label>
                    <span class="text-foreground/60 min-w-0 flex-1 break-all text-sm" data-picture-filename
                        aria-live="polite">{{ $hasPicture ? 'Current picture is saved' : 'No file selected' }}</span>
                </div>
                <p class="text-destructive text-sm" id="picture-client-error" data-picture-error role="alert" hidden></p>
                @if ($hasPictureError)
                    <x-alert type="error" id="picture-error">{{ $errors->first('picture') }}</x-alert>
                @endif
                <p class="text-foreground/60 text-sm" id="picture-help">Upload a JPG, PNG or WebP image, up to 2 MB and 4096
                    × 4096 pixels. Leave blank to keep your current picture.</p>
            </div>

            <div class="flex flex-col gap-2">
                <label class="text-sm font-medium" for="biography">Biography</label>
                <textarea @class(['input', 'border-destructive' => $hasBiographyError]) id="biography" name="biography" rows="5" maxlength="2000"
                    @if ($hasBiographyError) aria-invalid="true" aria-describedby="biography-error" @endif>{{ is_scalar($biography) ? $biography : '' }}</textarea>
                @if ($hasBiographyError)
                    <x-alert type="error" id="biography-error">{{ $errors->first('biography') }}</x-alert>
                @endif
            </div>

            <div class="flex flex-wrap gap-3">
                <button class="btn btn-primary" type="submit">Save changes</button>
                <a class="btn" href="{{ route('profile.show', $user) }}" data-confirm-discard>Preview</a>
            </div>
        </div>
    </form>

    {{-- A separate form, so saving the profile never sends password fields (and the other way round). --}}
    <form class="border-border mx-auto mt-12 max-w-xl scroll-mt-24 border-t pt-12" id="change-password" method="POST"
        action="{{ route('profile.password') }}">
        @csrf
        @method('PATCH')

        <h2 class="mb-2 text-2xl font-bold">Change password</h2>
        <p class="text-foreground/60 mb-8">Enter your current password, then the new one twice. It can't be a password
            you've used before. "Remember me" sign-ins on other devices will stop working.</p>

        <div class="flex flex-col gap-6">
            <x-form-field name="current_password" label="Current password" type="password" autocomplete="current-password"
                required />
            <x-form-field name="password" label="New password" type="password" autocomplete="new-password" minlength="8"
                required />
            <x-form-field name="password_confirmation" label="Confirm new password" type="password"
                autocomplete="new-password" minlength="8" required />

            <div>
                <button class="btn btn-primary" type="submit">Change password</button>
            </div>
        </div>
    </form>

    {{-- The button opens a dialog; only the dialog's button sends DELETE /profile. --}}
    @php($deleteError = $errors->deleteAccount->first('current_password'))
    <form class="border-border mx-auto mt-12 max-w-xl scroll-mt-24 border-t pt-12" id="delete-account" method="POST"
        action="{{ route('profile.destroy') }}">
        @csrf
        @method('DELETE')

        <h2 class="text-destructive mb-2 text-2xl font-bold">Delete account</h2>
        <p class="text-foreground/60 mb-8">Your active listings and the auctions you're leading will be stopped, and your
            name, email, picture, biography and notifications will be removed. Any credit left in your account is lost. Past
            trades stay on record under "Deleted user". This can't be undone.</p>

        <div class="flex flex-col gap-6">
            <div class="flex flex-col gap-2">
                <label class="text-sm font-medium" for="delete_current_password">Current password</label>
                <input @class(['input w-full', 'border-destructive' => $deleteError]) id="delete_current_password" name="current_password" type="password"
                    autocomplete="current-password" required
                    @if ($deleteError) aria-invalid="true" aria-describedby="delete_current_password-error" @endif>
                @if ($deleteError)
                    <x-alert type="error" id="delete_current_password-error"
                        class="p-2 text-sm">{{ $deleteError }}</x-alert>
                @endif
            </div>

            <div>
                <button class="btn btn-destructive" type="button" data-open-dialog="delete-account-dialog"
                    data-validate-field="current_password">Delete account</button>
            </div>
        </div>

        <x-confirm-dialog id="delete-account-dialog" title="Delete your account?" confirm="Delete my account"
            :action="route('profile.destroy')">
            You'll be signed out and won't be able to sign in again. This can't be undone.
        </x-confirm-dialog>
    </form>
@endsection
