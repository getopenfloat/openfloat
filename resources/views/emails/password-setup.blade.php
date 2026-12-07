<x-email.layout title="Set up your OpenFloat account" preview="Use this one-time link to set your OpenFloat password."
    action-label="Set your password" :action-url="$setupUrl ?? null" :mail-message="$message ?? null">
    <x-slot:greeting>Hi {{ $displayName ?? 'there' }},</x-slot:greeting>

    Your OpenFloat account is ready. Set a password to sign in and start exploring the marketplace.

    <x-slot:note>
        One use only. Your setup link expires after one hour. If you weren’t expecting this invitation, you can ignore
        this email.
    </x-slot:note>
</x-email.layout>
