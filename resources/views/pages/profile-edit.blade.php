@extends('layouts.account')

@section('title', 'Edit profile | OpenFloat')

@section('settings')
    @php
        $hasPicture = $user->hasProfilePicture();
        $hasPictureError = $errors->has('picture');
        $hasBiographyError = $errors->has('biography');
        $biography = old('biography', $user->biography);
    @endphp
    <div class="flex max-w-2xl flex-col gap-6">
        <x-panel title="Public profile">
            <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" data-profile-edit
                data-unsaved-form data-saved-values="{{ json_encode($user->only(['display_name', 'biography'])) }}">
                @csrf
                @method('PATCH')

                <div class="flex flex-col gap-6">
                    <x-form-field name="display_name" label="Display name" :value="old('display_name', $user->display_name)" autocomplete="nickname" required
                        maxlength="250" />

                    <div class="flex min-w-0 flex-col gap-2">
                        <label class="text-sm font-medium" for="picture">Profile picture <span
                                class="text-foreground-muted font-normal">(optional)</span></label>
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
                            <span class="text-foreground-muted min-w-40 flex-1 break-all text-sm" data-picture-filename
                                role="status">{{ $hasPicture ? 'Current picture is saved' : 'No file selected' }}</span>
                        </div>
                        <p class="text-destructive text-sm" id="picture-client-error" data-picture-error role="alert"
                            hidden></p>
                        @if ($hasPictureError)
                            <x-alert type="error" id="picture-error">{{ $errors->first('picture') }}</x-alert>
                        @endif
                        <p class="text-foreground-muted text-sm" id="picture-help">JPG, PNG or WebP, up to 2 MB.</p>
                    </div>

                    <div class="flex flex-col gap-2">
                        <label class="text-sm font-medium" for="biography">Biography <span
                                class="text-foreground-muted font-normal">(optional)</span></label>
                        <textarea @class(['input', 'border-destructive' => $hasBiographyError]) id="biography" name="biography" rows="5" maxlength="2000"
                            @if ($hasBiographyError) aria-invalid="true" aria-describedby="biography-error" @endif>{{ is_scalar($biography) ? $biography : '' }}</textarea>
                        @if ($hasBiographyError)
                            <x-alert type="error" id="biography-error">{{ $errors->first('biography') }}</x-alert>
                        @endif
                    </div>

                    <div class="flex flex-wrap gap-3">
                        <button class="btn btn-primary" type="submit">Save changes</button>
                        <a class="btn" href="{{ route('profile.show', $user) }}" data-confirm-discard>View saved
                            profile</a>
                    </div>
                </div>
            </form>
        </x-panel>

        {{-- A separate form, so saving the profile never sends password fields (and the other way round). --}}
        <x-panel class="scroll-mt-24" id="change-password" title="Change password"
            description="Other devices will be signed out.">
            <form method="POST" action="{{ route('profile.password') }}">
                @csrf
                @method('PATCH')

                <div class="flex flex-col gap-6">
                    <x-form-field name="current_password" label="Current password" type="password"
                        autocomplete="current-password" required />
                    <x-form-field name="password" label="New password" type="password" autocomplete="new-password"
                        minlength="8" required hint="Use at least 8 characters." />
                    <x-form-field name="password_confirmation" label="Confirm new password" type="password"
                        autocomplete="new-password" minlength="8" required />

                    <div>
                        <button class="btn btn-primary" type="submit">Change password</button>
                    </div>
                </div>
            </form>
        </x-panel>

        <x-panel class="border-destructive scroll-mt-24" id="delete-account" title="Delete account"
            description='Stops your listings and leading bids, removes your personal details and forfeits your credit. Past trades stay under "Deleted user".'>
            <form method="POST" action="{{ route('profile.destroy') }}">
                @csrf
                @method('DELETE')

                <div class="flex flex-col gap-6">
                    <x-form-field id="delete_current_password" name="current_password" label="Current password"
                        type="password" autocomplete="current-password" :errors="$errors->deleteAccount" required />

                    <div class="flex flex-col gap-2">
                        <label class="flex items-start gap-2 text-sm">
                            <input class="mt-0.5" type="checkbox" name="confirm" value="1" required>
                            I understand that I will be signed out, cannot sign in again and that this cannot be undone.
                        </label>
                        @error('confirm', 'deleteAccount')
                            <x-alert type="error" class="p-2 text-sm">{{ $message }}</x-alert>
                        @enderror
                    </div>

                    <div>
                        <button class="btn btn-destructive" type="submit">Delete account</button>
                    </div>
                </div>
            </form>
        </x-panel>
    </div>
@endsection
