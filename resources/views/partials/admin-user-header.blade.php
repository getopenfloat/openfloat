<section class="my-6" aria-labelledby="user-name" data-admin-user-header>
    <x-profile-header :user="$user" heading-id="user-name">
        <x-slot:heading>
            {{ $user->display_name }}
            <span class="text-foreground-muted text-sm font-normal">#{{ $user->id }}</span>
        </x-slot:heading>
        <x-slot:metadata>
            <div class="mt-2">
                <x-account-state-pill :state="$user->state" />
                <span class="text-foreground/70 text-sm">User since: {{ $user->created_at->format('F Y') }}</span>
            </div>
        </x-slot:metadata>
    </x-profile-header>
</section>
