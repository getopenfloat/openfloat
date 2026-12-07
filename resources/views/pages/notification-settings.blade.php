@extends('layouts.app')

@section('title', 'Notification settings | OpenFloat')

@section('content')
    <form class="mx-auto max-w-xs" method="POST" action="{{ route('notifications.settings.update') }}">
        @csrf
        @method('PATCH')

        <h1 class="mb-2 text-3xl font-bold">Notification settings</h1>
        <p class="text-foreground/60 mb-6">Choose which alerts you receive for auctions you follow. You’ll still receive
            alerts for auctions you list or bid on and confirmations for your purchases and sales.</p>

        <x-form-fieldset legend="Followed auctions">
            @foreach ($preferences as $name => $label)
                <input type="hidden" name="{{ $name }}" value="0">
                <label class="flex items-center gap-2 text-sm" for="{{ $name }}">
                    <input class="accent-primary size-4" id="{{ $name }}" type="checkbox" name="{{ $name }}"
                        value="1" @checked(old($name, $settings->$name))
                        @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror>
                    {{ $label }}
                </label>
                @error($name)
                    <x-alert type="error" id="{{ $name }}-error" class="p-2 text-sm">{{ $message }}</x-alert>
                @enderror
            @endforeach
        </x-form-fieldset>

        <button class="btn btn-primary mt-6" type="submit">Save preferences</button>
    </form>
@endsection
