<?php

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
use App\Http\Controllers\Auth\PasswordSetupController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\BidHistoryController;
use App\Http\Controllers\FollowController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\ListingDraftController;
use App\Http\Controllers\ListingLiveController;
use App\Http\Controllers\ListingTradeController;
use App\Http\Controllers\MarketController;
use App\Http\Controllers\NewItemController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseController;
use Illuminate\Support\Facades\Route;

// Public landing page.
Route::get('/', LandingController::class)->name('landing');
Route::view('/skin-guide', 'pages.skin-guide')->name('skin-guide');
Route::view('/about', 'pages.about')->name('about');
Route::view('/contact', 'pages.contact')->name('contact');
Route::get('/market', MarketController::class)->name('market');
Route::get('/listings/live/events', [ListingLiveController::class, 'events'])->name('listings.live.events');
Route::get('/listings/{listing}', ListingController::class)->whereNumber('listing')->name('listings.show');
Route::get('/variants/{variant}/market', AttachmentInfoController::class)->name('variants.market');
Route::get('/listings/{listing}/bids', BidHistoryController::class)->name('listings.bids');

// Reference of the shared Blade components. Public for now.
Route::view('/system-design', 'pages.system-design')->name('system-design');

Route::middleware('auth')->group(function () {
    Route::get('/purchases', [PurchaseController::class, 'index'])->name('purchases.index');
    Route::get('/purchases/{purchase}/rating', [PurchaseController::class, 'rate'])->whereNumber('purchase')->name('purchases.rate');
    Route::post('/purchases/{purchase}/rating', [PurchaseController::class, 'storeRating'])->whereNumber('purchase')->name('purchases.rating.store');
    Route::get('/my-listings', [ListingController::class, 'index'])->name('listings.index');
    Route::get('/listings/{listing}/edit', [ListingController::class, 'edit'])->whereNumber('listing')->name('listings.edit');
    Route::patch('/listings/{listing}', [ListingController::class, 'update'])->whereNumber('listing')->name('listings.update');
    Route::post('/listings/{listing}/withdraw', [ListingController::class, 'withdraw'])->whereNumber('listing')->name('listings.withdraw');
    Route::get('/inventory', InventoryController::class)->name('inventory');
    Route::get('/inventory/{instance}/listing-draft', [ListingDraftController::class, 'create'])->whereNumber('instance')->name('listing-drafts.create');
    Route::post('/inventory/{instance}/listing-draft', [ListingDraftController::class, 'store'])->whereNumber('instance')->name('listing-drafts.store');
    Route::get('/listing-drafts/{listing}/edit', [ListingDraftController::class, 'edit'])->whereNumber('listing')->name('listing-drafts.edit');
    Route::patch('/listing-drafts/{listing}', [ListingDraftController::class, 'update'])->whereNumber('listing')->name('listing-drafts.update');
    Route::delete('/listing-drafts/{listing}', [ListingDraftController::class, 'destroy'])->whereNumber('listing')->name('listing-drafts.destroy');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/inventory/new', [NewItemController::class, 'create'])->name('inventory.new');
    Route::post('/inventory', [NewItemController::class, 'store'])->name('inventory.store');
    Route::post('/notifications/read', [NotificationController::class, 'read'])->name('notifications.read');
    Route::post('/notifications/snooze', [NotificationController::class, 'snooze'])->name('notifications.snooze');
    Route::get('/following', [FollowController::class, 'index'])->name('following');
    Route::post('/listings/{listing}/follow', [FollowController::class, 'toggle'])->whereNumber('listing')->name('listings.follow');
    Route::post('/listings/{listing}/bids', [ListingTradeController::class, 'bid'])->whereNumber('listing')->name('listings.bid');
    Route::post('/listings/{listing}/purchase', [ListingTradeController::class, 'buy'])->whereNumber('listing')->name('listings.buy');
});
Route::get('/profile/{user}', [ProfileController::class, 'show'])->whereNumber('user')->name('profile.show');

// Authentication.
Route::controller(LoginController::class)->group(function () {
    Route::get('/login', 'showLoginForm')->name('login');
    Route::post('/login', 'authenticate');
});

Route::controller(LogoutController::class)->group(function () {
    Route::post('/logout', 'logout')->name('logout');
});

Route::controller(RegisterController::class)->group(function () {
    Route::get('/register', 'showRegistrationForm')->name('register');
    Route::post('/register', 'register');
});

Route::get('/password/setup/{token}', [PasswordSetupController::class, 'show'])->name('password.setup');
Route::post('/password/setup/{token}', [PasswordSetupController::class, 'store'])->name('password.setup.store');

// Administration.
Route::prefix('admin')->name('admin.')->group(function () {
    Route::redirect('/', '/admin/login')->name('index');

    Route::controller(AdminLoginController::class)->group(function () {
        Route::get('/login', 'showLoginForm')->name('login');
        Route::post('/login', 'authenticate');
    });

    Route::middleware('auth:admin')->group(function () {
        Route::get('/home', AdminHomeController::class)->name('home');
        Route::get('/users', AdminUsersController::class)->name('users');
        Route::get('/users/create', [CreateUserController::class, 'create'])->name('users.create');
        Route::post('/users', [CreateUserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/setup-link', [CreateUserController::class, 'showSetupLink'])->whereNumber('user')->name('users.setup-link');
        Route::get('/users/{user}', [InspectUserController::class, 'show'])->whereNumber('user')->name('users.show');
        Route::get('/users/{user}/edit', [InspectUserController::class, 'edit'])->whereNumber('user')->name('users.edit');
        Route::patch('/users/{user}', [InspectUserController::class, 'update'])->whereNumber('user')->name('users.update');
        Route::post('/users/{user}/block', [InspectUserController::class, 'block'])->whereNumber('user')->name('users.block');
        Route::post('/users/{user}/unblock', [InspectUserController::class, 'unblock'])->whereNumber('user')->name('users.unblock');
        Route::post('/users/{user}/close', [InspectUserController::class, 'close'])->whereNumber('user')->name('users.close');
        Route::get('/listings', [AdminListingsController::class, 'index'])->name('listings');
        Route::get('/listings/{listing}', [AdminListingsController::class, 'show'])->whereNumber('listing')->name('listings.show');
        Route::post('/listings/{listing}/redact', [AdminListingsController::class, 'redact'])->whereNumber('listing')->name('listings.redact');
        Route::post('/listings/{listing}/stop', [AdminListingsController::class, 'stop'])->whereNumber('listing')->name('listings.stop');
        Route::get('/reports', [AdminReportsController::class, 'index'])->name('reports');
        Route::get('/reports/{report}', [AdminReportsController::class, 'show'])->whereNumber('report')->name('reports.show');
        Route::post('/reports/{report}/review', [AdminReportsController::class, 'review'])->whereNumber('report')->name('reports.review');
        Route::post('/logout', [AdminLogoutController::class, 'logout'])->name('logout');
    });
});
