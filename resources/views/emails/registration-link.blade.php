<x-email.layout title="Verify your OpenFloat email" preview="Confirm your email to finish creating your account."
    action-label="Review registration" :action-url="$verificationUrl" :mail-message="$message ?? null">
    <x-slot:greeting>Hi {{ $displayName }},</x-slot:greeting>

    Open the link below and confirm your email to create your OpenFloat account.

    <x-slot:note>
        This link expires in {{ config('auth.registration_link.expiry_seconds') / 60 }} minutes and can only be used
        once.
        If you didn’t start this registration, ignore this email.
    </x-slot:note>
</x-email.layout>
