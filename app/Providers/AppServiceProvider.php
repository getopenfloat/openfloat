<?php

namespace App\Providers;

use App\Enums\NotificationKind;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use SocialiteProviders\Manager\SocialiteWasCalled;
use SocialiteProviders\Steam\SteamExtendSocialite;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(SocialiteWasCalled::class, [SteamExtendSocialite::class, 'handle']);

        // Laravel's @csrf adds autocomplete="off" to a hidden input, which is invalid HTML.
        Blade::directive('csrf', fn () => '<input type="hidden" name="_token" value="<?php echo e(csrf_token()); ?>">');

        View::composer('components.navbar', function ($view) {
            $isUser = auth()->check() && auth()->getDefaultDriver() !== 'admin';
            $view->with('credit', $isUser ? auth()->user()->credit() : null);
        });

        View::composer('components.notifications-popover', function ($view) {
            $user = auth()->user();
            if (! $user) {
                $view->with(['events' => collect(), 'unreadCount' => 0, 'snoozedUntil' => null]);

                return;
            }
            $visibleEvents = $user->events()
                // Withdrawing an auction stops it and then deletes it; only show the "deleted" one.
                ->where(fn ($query) => $query
                    ->where('event.kind', '!=', NotificationKind::Stopped)
                    ->orWhereHas('listing', fn ($listing) => $listing->whereNull('deleted_at')));

            $view->with([
                'events' => (clone $visibleEvents)
                    ->with(['listing.snapshot', 'listing.purchase.buyer', 'purchase.buyer', 'purchase.listing.snapshot'])
                    ->orderByDesc('event.id')
                    ->limit(8)
                    ->get(),
                'unreadCount' => (clone $visibleEvents)->wherePivotNull('read_at')->count(),
                'snoozedUntil' => $user->notificationSettings()->first()?->snoozed_until,
            ]);
        });

        View::composer('components.listing.follow', function ($view) {
            $view->with('following', auth()->user()?->follows($view->getData()['listing']) ?? false);
        });
    }
}
