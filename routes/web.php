<?php

use App\Http\Controllers\BookingController;
use App\Http\Controllers\PageController;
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

Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
