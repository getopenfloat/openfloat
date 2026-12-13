<x-email.layout title="Reset your OpenFloat password" preview="Use this one-time link to reset your OpenFloat password."
    action-label="Reset your password" :action-url="$resetUrl" :mail-message="$message ?? null">
    <x-slot:greeting>Hi {{ $displayName }},</x-slot:greeting>

    Use the link below to choose a new password for your OpenFloat account.

    <x-slot:note>
        This link can be used once and expires after one hour. If you didn’t request a reset, you can ignore this email.
    </x-slot:note>
</x-email.layout>
