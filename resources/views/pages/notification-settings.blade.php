@extends('layouts.account')

@section('title', 'Notification settings | OpenFloat')

@section('settings')
    <x-panel class="max-w-2xl" title="Notifications"
        description="For auctions you follow. Alerts about your own listings, bids and trades are always on.">
        <form method="POST" action="{{ route('notifications.settings.update') }}">
            @csrf
            @method('PATCH')

            <fieldset class="flex flex-col gap-3">
                <legend class="mb-3 text-sm font-semibold">Followed auctions</legend>
                @foreach ($preferences as $name => $label)
                    <input type="hidden" name="{{ $name }}" value="0">
                    <label class="flex items-center gap-2 text-sm" for="{{ $name }}">
                        <input class="accent-primary size-4" id="{{ $name }}" type="checkbox"
                            name="{{ $name }}" value="1" @checked(old($name, $settings->$name))
                            @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror>
                        {{ $label }}
                    </label>
                    @error($name)
                        <x-alert type="error" id="{{ $name }}-error" class="p-2 text-sm">{{ $message }}</x-alert>
                    @enderror
                @endforeach
            </fieldset>

            <button class="btn btn-primary mt-6" type="submit">Save preferences</button>
        </form>
    </x-panel>
@endsection
