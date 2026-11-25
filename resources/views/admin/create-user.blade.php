@extends('layouts.admin')
@section('title', 'Create user | Administration')

@section('content')
    <a class="btn btn-secondary btn-sm mb-4" href="{{ route('admin.users') }}">Back to users</a>
    <form method="POST" action="{{ route('admin.users.store') }}">
        @csrf
        <x-form-fieldset legend="Create user">
            <x-form-field :errors="$errors" name="display_name" label="Display name" :value="$input['display_name'] ?? ''" required
                maxlength="250" />
            <x-form-field :errors="$errors" name="email" type="email" label="Email" :value="$input['email'] ?? ''" required
                maxlength="250" />
            <button type="submit" class="btn btn-primary">Create user</button>
        </x-form-fieldset>
    </form>
@endsection
