<?php

use App\Http\Controllers\Account\AccountController;
use App\Http\Controllers\Account\AuthController;
use App\Http\Controllers\Account\GoogleController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PublicFileController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\VehicleController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/rates', [PageController::class, 'rates'])->name('rates');
Route::get('/how-to-rent', [PageController::class, 'howToRent'])->name('how-to-rent');
Route::get('/corporate-rental', [PageController::class, 'corporate'])->name('corporate');
Route::get('/chauffeur-airport-transfer', [PageController::class, 'chauffeur'])->name('chauffeur');
Route::get('/my-booking', [PageController::class, 'myBooking'])->name('booking.lookup');
Route::get('/services',[PageController::class, 'services'])->name('services');
Route::get('/services/{service:slug}', [PageController::class, 'service'])->name('services.show');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::view('/photo-credits', 'pages.photo-credits')->name('photo-credits');
Route::get('/terms', [PageController::class, 'terms'])->name('terms');
Route::get('/privacy', [PageController::class, 'privacy'])->name('privacy');

Route::get('/vehicles', [VehicleController::class, 'index'])->name('vehicles.index');
Route::get('/vehicles/{vehicle:slug}', [VehicleController::class, 'show'])->name('vehicles.show');

// Signed link: only the customer who just booked can see their booking summary.
Route::get('/booking/{booking:reference}/confirmed', [BookingController::class, 'confirmed'])
    ->middleware('signed')
    ->name('booking.confirmed');

// Uploaded photos on hosts without the public/storage link (where the link exists, the web server answers first).
Route::get('/storage/{path}', PublicFileController::class)->where('path', '.*')->withoutMiddleware('web')->name('public-file');

Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');

// Customer accounts.
Route::prefix('account')->name('account.')->group(function () {
    Route::middleware('customer:guest')->group(function () {
        Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
        Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,10');
        Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:20,1');
        Route::get('/forgot-password', [AuthController::class, 'showForgot'])->name('password.request');
        Route::post('/forgot-password', [AuthController::class, 'sendReset'])->middleware('throttle:5,10')->name('password.email');
        Route::get('/reset-password/{token}', [AuthController::class, 'showReset'])->name('password.reset');
        Route::post('/reset-password', [AuthController::class, 'reset'])->middleware('throttle:10,10')->name('password.update');
        Route::get('/google', [GoogleController::class, 'redirect'])->middleware('throttle:20,1')->name('google');
        Route::get('/google/callback', [GoogleController::class, 'callback'])->middleware('throttle:20,1')->name('google.callback');
    });

    Route::middleware('customer')->group(function () {
        Route::get('/', [AccountController::class, 'index'])->name('home');
        Route::post('/bookings', [AccountController::class, 'claim'])->name('bookings.claim');
        Route::post('/bookings/{booking:reference}/cancel', [AccountController::class, 'cancel'])->name('bookings.cancel');
        Route::get('/profile', [AccountController::class, 'profile'])->name('profile');
        Route::post('/profile', [AccountController::class, 'update'])->name('profile.update');
        Route::post('/password', [AccountController::class, 'password'])->name('password');
        Route::post('/delete', [AccountController::class, 'destroy'])->name('destroy');
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    });
});
