<section class="my-6" aria-labelledby="user-name">
    <x-profile-header :user="$user" heading-id="user-name">
        <x-slot:heading>
            {{ $user->display_name }}
            <span class="text-foreground-muted text-sm font-normal">#{{ $user->id }}</span>
        </x-slot:heading>
        <x-slot:metadata>
            <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1">
                <x-admin.state-pill :state="$user->state" />
                <span class="text-foreground/70 text-sm">User since: {{ $user->created_at->format('F Y') }}</span>
                <span class="text-foreground-muted text-sm">·</span>
                <span class="text-foreground/70 text-sm">Listings: {{ $user->listings()->count() }}</span>
                <span class="text-foreground-muted text-sm">·</span>
                <span class="text-foreground/70 text-sm">Active Listings:
                    {{ $user->listings()->where('state', 'active')->count() }}</span>
                <span class="text-foreground-muted text-sm">·</span>
                <span class="text-foreground/70 text-sm">
                    <x-icons.star class="inline-block size-4 -translate-y-0.5" />
                    {{ $averageRating !== null ? number_format($averageRating, 1) . '/5' : 'No ratings yet' }}
                </span>
            </div>
        </x-slot:metadata>
    </x-profile-header>
</section>
