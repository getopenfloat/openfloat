<?php

use App\Http\Controllers\AccountActivityController;
use App\Http\Controllers\Admin\CreateUserController;
use App\Http\Controllers\Admin\HomeController as AdminHomeController;
use App\Http\Controllers\Admin\InspectUserController;
use App\Http\Controllers\Admin\ListingsController as AdminListingsController;
use App\Http\Controllers\Admin\ReportsController as AdminReportsController;
use App\Http\Controllers\Admin\UsersController as AdminUsersController;
use App\Http\Controllers\AttachmentInfoController;
use App\Http\Controllers\Auth\AdminLoginController;
use App\Http\Controllers\Auth\AdminLogoutController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\PasswordRecoverController;
use App\Http\Controllers\Auth\PasswordSetupController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\BidHistoryController;
use App\Http\Controllers\CreditController;
use App\Http\Controllers\DesignSystemController;
use App\Http\Controllers\FollowController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\ListingDraftController;
use App\Http\Controllers\ListingLiveController;
use App\Http\Controllers\ListingReportController;
use App\Http\Controllers\ListingTradeController;
use App\Http\Controllers\MarketController;
use App\Http\Controllers\NewItemController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\PriceAlertController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\SteamConnectionController;
use Illuminate\Support\Facades\Route;

Route::patterns([
    'alert' => '[0-9]+',
    'instance' => '[0-9]+',
    'listing' => '[0-9]+',
    'purchase' => '[0-9]+',
    'user' => '[0-9]+',
    'variant' => '[0-9]+',
]);

// M01: Authentication.
Route::controller(LoginController::class)->group(function () {
    Route::get('/login', 'showLoginForm')->name('login');
    Route::post('/login', 'authenticate')->middleware('throttle:10,1');
});

Route::post('/logout', [LogoutController::class, 'logout'])->name('logout');

Route::controller(RegisterController::class)->middleware('guest')->group(function () {
    Route::get('/register', 'showRegistrationForm')->name('register');
    Route::post('/register', 'register')->middleware('throttle:10,1,registration-send')->block(30);
    Route::get('/verify-email', 'showVerificationForm')->name('verification.notice');
    Route::match(['get', 'post'], '/verify-email/{token}', 'verify')->where('token', '[a-zA-Z0-9]{64}')
        ->middleware('throttle:10,1,registration-verify')->name('verification.verify');
    Route::post('/verify-email/resend', 'resend')->middleware('throttle:10,1,registration-send')->block(30)->name('verification.resend');
});

Route::controller(PasswordSetupController::class)->middleware('guest')->group(function () {
    Route::get('/password/setup/{token}', 'show')->name('password.setup');
    Route::post('/password/setup/{token}', 'store')->middleware('throttle:10,1')->name('password.setup.store');
});

Route::controller(PasswordRecoverController::class)->middleware('guest')->group(function () {
    Route::get('/forgot-password', 'showRequestForm')->name('password.request');
    Route::post('/forgot-password', 'sendResetLinkEmail')->middleware('throttle:10,1,password-recovery')->name('password.email');
});

// M02: Marketplace and public content.
Route::get('/market', MarketController::class)->name('market');
Route::get('/listings/{listing}', [ListingController::class, 'show'])->name('listings.show');

// HTML fragments and event streams for scripts, not full pages.
Route::prefix('fragments')->group(function () {
    Route::get('/listings/events', [ListingLiveController::class, 'events'])->name('listings.live.events');
    Route::get('/listings/{listing}/bids', BidHistoryController::class)->name('listings.bids');
    Route::get('/variants/{variant}/market', AttachmentInfoController::class)->name('variants.market');
});

Route::get('/', LandingController::class)->name('landing');
Route::view('/about', 'pages.about')->name('about');
Route::view('/contact', 'pages.contact')->name('contact');
Route::get('/design-system', DesignSystemController::class)->name('design-system');
Route::view('/skin-guide', 'pages.skin-guide')->name('skin-guide');
Route::get('/profile/{user}', [ProfileController::class, 'show'])->name('profile.show');

Route::middleware('auth')->group(function () {
    // M03: Trading. Actions on someone else's listing.
    Route::post('/listings/{listing}/bids', [ListingTradeController::class, 'bid'])->name('listings.bid');
    Route::patch('/listings/{listing}/automatic-bid', [ListingTradeController::class, 'automaticBid'])->name('listings.automatic-bid');
    Route::post('/listings/{listing}/purchase', [ListingTradeController::class, 'buy'])->name('listings.buy');
    Route::post('/listings/{listing}/follow', [FollowController::class, 'toggle'])->name('listings.follow');
    Route::post('/listings/{listing}/reports', [ListingReportController::class, 'store'])->name('listings.report');

    // M04: Notification actions from the popover.
    Route::get('/fragments/notifications/events', [NotificationController::class, 'events'])->name('notifications.events');
    Route::post('/notifications/read', [NotificationController::class, 'read'])->name('notifications.read');
    Route::post('/notifications/snooze', [NotificationController::class, 'snooze'])->name('notifications.snooze');

    Route::prefix('me')->group(function () {
        // M03: My inventory, listings, trades and watchlist.
        Route::get('/inventory', InventoryController::class)->name('inventory');
        Route::get('/inventory/new', [NewItemController::class, 'create'])->name('inventory.new');
        Route::post('/inventory', [NewItemController::class, 'store'])->name('inventory.store');
        Route::controller(SteamConnectionController::class)->prefix('inventory/steam')->name('steam.')->group(function () {
            Route::get('/', 'redirect')->name('redirect');
            Route::get('/callback', 'callback')->name('callback');
            Route::delete('/', 'destroy')->name('destroy');
        });
        Route::get('/inventory/{instance}/listing-draft', [ListingDraftController::class, 'create'])->name('listing-drafts.create');
        Route::post('/inventory/{instance}/listing-draft', [ListingDraftController::class, 'store'])->name('listing-drafts.store');
        Route::get('/listing-drafts/{listing}/edit', [ListingDraftController::class, 'edit'])->name('listing-drafts.edit');
        Route::patch('/listing-drafts/{listing}', [ListingDraftController::class, 'update'])->name('listing-drafts.update');
        Route::delete('/listing-drafts/{listing}', [ListingDraftController::class, 'destroy'])->name('listing-drafts.destroy');
        Route::get('/listings', [ListingController::class, 'index'])->name('listings.index');
        Route::get('/listings/{listing}/edit', [ListingController::class, 'edit'])->name('listings.edit');
        Route::patch('/listings/{listing}', [ListingController::class, 'update'])->name('listings.update');
        Route::delete('/listings/{listing}', [ListingController::class, 'withdraw'])->name('listings.withdraw');
        Route::get('/trades/purchases/{purchase}/rating', [PurchaseController::class, 'rate'])->name('purchases.rate');
        Route::post('/trades/purchases/{purchase}/rating', [PurchaseController::class, 'storeRating'])->name('purchases.rating.store');
        Route::get('/watchlist', [FollowController::class, 'index'])->name('following');
        Route::get('/price-alerts', [PriceAlertController::class, 'index'])->name('price-alerts.index');
        Route::get('/price-alerts/new', [PriceAlertController::class, 'create'])->name('price-alerts.create');
        Route::post('/price-alerts', [PriceAlertController::class, 'store'])->name('price-alerts.store');
        Route::delete('/price-alerts/{alert}', [PriceAlertController::class, 'destroy'])->name('price-alerts.destroy');

        // M04: Account settings.
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::patch('/profile/password', [PasswordController::class, 'update'])->name('profile.password');
        Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
        Route::get('/notifications', [NotificationController::class, 'editSettings'])->name('notifications.settings');
        Route::patch('/notifications', [NotificationController::class, 'updateSettings'])->name('notifications.settings.update');

        // M04: My area, trades (purchases, sales, bids or statistics) and credit.
        Route::name('account.')->group(function () {
            Route::get('/', [AccountActivityController::class, 'overview'])->name('overview');
            Route::redirect('/trades', '/me/trades/purchases');
            Route::get('/trades/bids', [AccountActivityController::class, 'bids'])->name('bids');
            Route::get('/trades/stats', [AccountActivityController::class, 'stats'])->name('stats');
            Route::get('/trades/{side}', [AccountActivityController::class, 'trades'])->whereIn('side', ['purchases', 'sales'])->name('trades');
            Route::get('/credit', [CreditController::class, 'index'])->name('credit');
            Route::post('/credit', [CreditController::class, 'store'])->name('credit.store');
            Route::get('/credit/statement', [CreditController::class, 'statement'])->name('credit.statement');
        });
    });
});

// M05: Administration.
Route::prefix('admin')->name('admin.')->group(function () {
    Route::redirect('/', '/admin/login')->name('index');

    Route::controller(AdminLoginController::class)->group(function () {
        Route::get('/login', 'showLoginForm')->name('login');
        Route::post('/login', 'authenticate')->middleware('throttle:10,1');
    });

    Route::middleware('auth:admin')->group(function () {
        Route::get('/home', AdminHomeController::class)->name('home');
        Route::get('/users', AdminUsersController::class)->name('users');
        Route::get('/users/create', [CreateUserController::class, 'create'])->name('users.create');
        Route::post('/users', [CreateUserController::class, 'store'])->name('users.store');
        Route::post('/users/{user}/reinvite', [CreateUserController::class, 'reinvite'])->whereNumber('user')->name('users.reinvite');
        Route::post('/users/{user}/cancel-invitation', [InspectUserController::class, 'cancelInvitation'])->whereNumber('user')->name('users.cancel-invitation');
        Route::get('/users/{user}', [InspectUserController::class, 'show'])->whereNumber('user')->name('users.show');
        Route::get('/users/{user}/edit', [InspectUserController::class, 'edit'])->whereNumber('user')->name('users.edit');
        Route::patch('/users/{user}', [InspectUserController::class, 'update'])->whereNumber('user')->name('users.update');
        Route::post('/users/{user}/block', [InspectUserController::class, 'block'])->whereNumber('user')->name('users.block');
        Route::post('/users/{user}/unblock', [InspectUserController::class, 'unblock'])->whereNumber('user')->name('users.unblock');
        Route::post('/users/{user}/close', [InspectUserController::class, 'close'])->whereNumber('user')->name('users.close');
        Route::get('/listings', [AdminListingsController::class, 'index'])->name('listings');
        Route::get('/listings/{listing}', [AdminListingsController::class, 'show'])->whereNumber('listing')->name('listings.show');
        Route::post('/listings/{listing}/redact', [AdminListingsController::class, 'redact'])->whereNumber('listing')->name('listings.redact');
        Route::post('/listings/{listing}/redact-rating', [AdminListingsController::class, 'redactRating'])->whereNumber('listing')->name('listings.redact-rating');
        Route::post('/listings/{listing}/stop', [AdminListingsController::class, 'stop'])->whereNumber('listing')->name('listings.stop');
        Route::get('/reports', [AdminReportsController::class, 'index'])->name('reports');
        Route::get('/reports/{report}', [AdminReportsController::class, 'show'])->whereNumber('report')->name('reports.show');
        Route::post('/reports/{report}/review', [AdminReportsController::class, 'review'])->whereNumber('report')->name('reports.review');
        Route::post('/logout', [AdminLogoutController::class, 'logout'])->name('logout');
    });
});
