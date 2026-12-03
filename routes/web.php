<?php

use App\Http\Controllers\AdminMessageController;
use App\Http\Controllers\AdminSessionController;
use App\Http\Controllers\ContentImageController;
use App\Http\Controllers\FormController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\VisitBeaconController;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Spatie\Honeypot\ProtectAgainstSpam;

Route::livewire('/', 'pages::home')->name('home');
Route::livewire('/meet-the-owner', 'pages::meet-the-owner')->name('meet-the-owner');
Route::livewire('/privacy-policy', 'pages::privacy-policy')->name('privacy-policy');
Route::livewire('/terms-of-service', 'pages::terms-of-service')->name('terms-of-service');
Route::livewire('/products/{product:slug}', 'pages::product')->name('products.show');

Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');

Route::get('/my-ip', function () {
    return response()
        ->view('pages.my-ip', ['ip' => request()->ip()])
        ->header('X-Robots-Tag', 'noindex, nofollow');
})->name('my-ip');

/*
 * The anonymous counting beacons check their own signed token and origin, so they skip CSRF and,
 * like the counting itself, never start a session or set a cookie.
 */
$cookielessBeacon = [PreventRequestForgery::class, StartSession::class, ShareErrorsFromSession::class, AddQueuedCookiesToResponse::class];

Route::post('/v', [VisitBeaconController::class, 'store'])->name('visits.beacon')->withoutMiddleware($cookielessBeacon);
Route::post('/e', [VisitBeaconController::class, 'event'])->name('visits.event')->withoutMiddleware($cookielessBeacon)->middleware('throttle:60,1');
Route::get('/archive', [VisitBeaconController::class, 'honeypot'])->name('visits.honeypot');

/*
 * Images uploaded in the admin are kept in the database (the server's disk is wiped on deploy).
 * They are public and cached by browsers, so they skip the session and cookies too.
 */
Route::get('/content-images/{contentImage}/{format}', ContentImageController::class)
    ->whereNumber('contentImage')
    ->whereIn('format', ['original', 'webp'])
    ->name('content-images.show')
    ->withoutMiddleware($cookielessBeacon);

Route::post('/contact', [FormController::class, 'submit'])->name('contact.submit')->middleware([ProtectAgainstSpam::class, 'throttle:10,1']);

Route::get('/admin/messages/{identifier}/{token}', [AdminMessageController::class, 'index'])->name('admin.messages.index');
Route::patch('/admin/messages/{identifier}/{token}/{contactMessage}', [AdminMessageController::class, 'update'])->name('admin.messages.update');
Route::delete('/admin/messages/{identifier}/{token}/{contactMessage}', [AdminMessageController::class, 'destroy'])->name('admin.messages.destroy');

Route::livewire('/admin/login', 'pages::admin.login')->name('admin.login')->middleware('guest');

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::post('/logout', [AdminSessionController::class, 'destroy'])->name('logout');

    Route::livewire('/products', 'pages::admin.products')->name('products.index');
    Route::livewire('/products/create', 'pages::admin.product-form')->name('products.create');
    Route::livewire('/products/{product}/edit', 'pages::admin.product-form')->name('products.edit');

    Route::livewire('/services', 'pages::admin.services')->name('services.index');
    Route::livewire('/services/create', 'pages::admin.service-form')->name('services.create');
    Route::livewire('/services/{service}/edit', 'pages::admin.service-form')->name('services.edit');

    Route::livewire('/work', 'pages::admin.work')->name('work.index');
    Route::livewire('/work/create', 'pages::admin.work-form')->name('work.create');
    Route::livewire('/work/{pastWork}/edit', 'pages::admin.work-form')->name('work.edit');
});
