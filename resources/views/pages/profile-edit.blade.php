@extends('layouts.app')

@section('title', 'Edit profile | OpenFloat')

@section('content')
    @php
        $hasPicture = $user->hasProfilePicture();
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
                <div
                    class="border-input bg-card @error('picture') border-destructive @enderror flex flex-wrap items-center gap-3 rounded-lg border p-4">
                    <input class="peer sr-only" id="picture" name="picture" type="file"
                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                        aria-describedby="picture-help picture-client-error @error('picture') picture-error @enderror"
                        @error('picture') aria-invalid="true" @enderror>
                    <img class="size-16 shrink-0 rounded-full object-cover" data-picture-preview
                        @if ($hasPicture) src="{{ $user->picture }}" @else hidden @endif
                        alt="Current profile picture" width="64" height="64" referrerpolicy="no-referrer">
                    <label
                        class="btn btn-primary peer-focus-visible:outline-primary shrink-0 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2"
                        for="picture">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"
                            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 16V4m-4 4 4-4 4 4M4 16v4h16v-4" />
                        </svg>
                        {{ $hasPicture ? 'Change picture' : 'Choose picture' }}
                    </label>
                    <span class="text-foreground/60 min-w-0 flex-1 break-all text-sm" data-picture-filename
                        aria-live="polite">{{ $hasPicture ? 'Current picture is saved' : 'No file selected' }}</span>
                </div>
                <p class="text-destructive text-sm" id="picture-client-error" data-picture-error role="alert" hidden></p>
                @error('picture')
                    <x-alert type="error" id="picture-error">{{ $message }}</x-alert>
                @enderror
                <p class="text-foreground/60 text-sm" id="picture-help">Upload a JPG, PNG or WebP image, up to 2 MB and 4096
                    × 4096 pixels. Leave blank to keep your current picture.</p>
            </div>

            <div class="flex flex-col gap-2">
                <label class="text-sm font-medium" for="biography">Biography</label>
                <textarea class="input @error('biography') border-destructive @enderror" id="biography" name="biography" rows="5"
                    maxlength="2000" @error('biography') aria-invalid="true" aria-describedby="biography-error" @enderror>{{ is_scalar(old('biography', $user->biography)) ? old('biography', $user->biography) : '' }}</textarea>
                @error('biography')
                    <x-alert type="error" id="biography-error">{{ $message }}</x-alert>
                @enderror
            </div>

            <div class="flex flex-wrap gap-3">
                <button class="btn btn-primary" type="submit">Save changes</button>
                <a class="btn" href="{{ route('profile.show', $user) }}" data-confirm-discard>Preview</a>
            </div>
        </div>
    </form>
@endsection
