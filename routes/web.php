<?php

use App\Http\Controllers\AdminHomeController;
use App\Http\Controllers\AttachmentInfoController;
use App\Http\Controllers\Auth\AdminLoginController;
use App\Http\Controllers\Auth\AdminLogoutController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\BidHistoryController;
use App\Http\Controllers\FollowController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\MarketController;
use App\Http\Controllers\NewItemController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// Public landing page.
Route::get('/', LandingController::class)->name('landing');
Route::view('/skin-guide', 'pages.skin-guide')->name('skin-guide');
Route::view('/about', 'pages.about')->name('about');
Route::view('/contact', 'pages.contact')->name('contact');
Route::get('/market', MarketController::class)->name('market');
Route::get('/listings/{listing}', ListingController::class)->whereNumber('listing')->name('listings.show');
Route::get('/variants/{variant}/market', AttachmentInfoController::class)->name('variants.market');
Route::get('/listings/{listing}/bids', BidHistoryController::class)->name('listings.bids');

// Reference of the shared Blade components. Public for now.
Route::view('/system-design', 'pages.system-design')->name('system-design');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/inventory/new', [NewItemController::class, 'create'])->name('inventory.new');
    Route::post('/inventory', [NewItemController::class, 'store'])->name('inventory.store');
    Route::get('/following', [FollowController::class, 'index'])->name('following');
    Route::post('/listings/{listing}/follow', [FollowController::class, 'toggle'])->whereNumber('listing')->name('listings.follow');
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

// Administration.
Route::prefix('admin')->name('admin.')->group(function () {
    Route::redirect('/', '/admin/login')->name('index');

    Route::controller(AdminLoginController::class)->group(function () {
        Route::get('/login', 'showLoginForm')->name('login');
        Route::post('/login', 'authenticate');
    });

    Route::middleware('auth:admin')->group(function () {
        Route::get('/home', AdminHomeController::class)->name('home');

        // Not built yet: named so the admin menu links them, 404 until they exist.
        Route::get('/users', fn () => abort(404))->name('users');
        Route::get('/listings', fn () => abort(404))->name('listings');
        Route::get('/reports', fn () => abort(404))->name('reports');
        Route::post('/logout', [AdminLogoutController::class, 'logout'])->name('logout');
    });
});
