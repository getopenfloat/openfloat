@extends('layouts.admin')
@section('title', 'Password setup link | Administration')

@section('content')
    <section class="border-border bg-card mx-auto max-w-xl space-y-4 rounded-xl border p-6">
        <h1 class="text-xl font-semibold">User created</h1>
        <p class="text-foreground-muted text-sm">
            Copy this link and share it with {{ $user->email }} so they can set their password. The link expires in one
            hour.
        </p>
        <x-form-field :errors="$errors" name="setup_url" label="Password setup link" :value="$setupUrl" readonly
            onfocus="this.select()" />
        <a class="btn btn-secondary btn-sm" href="{{ route('admin.users.show', $user) }}">View user</a>
    </section>
@endsection
