<?php

use App\Http\Controllers\AdminHomeController;
use App\Http\Controllers\AttachmentInfoController;
use App\Http\Controllers\Auth\AdminLoginController;
use App\Http\Controllers\Auth\AdminLogoutController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\BidHistoryController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\MarketController;
use Illuminate\Support\Facades\Route;

// Public landing page.
Route::get('/', LandingController::class)->name('landing');
Route::get('/market', MarketController::class)->name('market');
Route::get('/listings/{listing}', ListingController::class)->whereNumber('listing')->name('listings.show');
Route::get('/variants/{variant}/market', AttachmentInfoController::class)->name('variants.market');
Route::get('/listings/{listing}/bids', BidHistoryController::class)->name('listings.bids');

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
    Route::controller(AdminLoginController::class)->group(function () {
        Route::get('/login', 'showLoginForm')->name('login');
        Route::post('/login', 'authenticate');
    });

    Route::middleware('auth:admin')->group(function () {
        Route::get('/home', AdminHomeController::class)->name('home');
        Route::post('/logout', [AdminLogoutController::class, 'logout'])->name('logout');
    });
});
