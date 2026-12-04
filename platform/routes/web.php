<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Web\CustomerBookingController;
use App\Http\Controllers\Web\FlightController;
use App\Http\Controllers\Web\PackageController;
use App\Http\Controllers\Web\TourController;
use App\Http\Controllers\Web\VisaController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::get('/dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

/*
| Public catalog & search (customer-facing, Inertia/React)
*/
Route::get('/flights', [FlightController::class, 'index'])->name('flights.index');
Route::get('/hotels', [\App\Http\Controllers\Web\HotelController::class, 'index'])->name('hotels.index');
Route::get('/tours', [TourController::class, 'index'])->name('tours.index');
Route::get('/tours/{slug}', [TourController::class, 'show'])->name('tours.show');
Route::get('/packages', [PackageController::class, 'index'])->name('packages.index');
Route::get('/packages/{slug}', [PackageController::class, 'show'])->name('packages.show');
Route::get('/visa', [VisaController::class, 'index'])->name('visa.index');
Route::get('/visa/{slug}', [VisaController::class, 'show'])->name('visa.show');

// Google social login (enabled only when GOOGLE_CLIENT_ID is configured)
Route::get('/auth/google', [\App\Http\Controllers\Auth\GoogleAuthController::class, 'redirect'])->name('auth.google');
Route::get('/auth/google/callback', [\App\Http\Controllers\Auth\GoogleAuthController::class, 'callback'])->name('auth.google.callback');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Customer dashboard — my bookings
    Route::get('/dashboard/bookings', [CustomerBookingController::class, 'index'])->name('bookings.index');
    Route::get('/dashboard/bookings/{booking}', [CustomerBookingController::class, 'show'])->name('bookings.show');

    // Flight booking (provider-driven): select offer → capture passengers → checkout
    Route::post('/flights/select', [FlightController::class, 'select'])->name('flights.select');
    Route::get('/flights/book', [FlightController::class, 'book'])->name('flights.book');
    Route::post('/flights/book', [FlightController::class, 'store'])->name('flights.store');

    // Booking submission (DB-driven products)
    Route::post('/tours/{slug}/book', [\App\Http\Controllers\Web\BookingController::class, 'storeTour'])->name('tours.book');
    Route::post('/packages/{slug}/register', [\App\Http\Controllers\Web\BookingController::class, 'storePackage'])->name('packages.register');
    Route::post('/visa/{slug}/apply', [\App\Http\Controllers\Web\BookingController::class, 'storeVisa'])->name('visa.apply');

    // Unified checkout
    Route::get('/checkout/{booking}', [\App\Http\Controllers\Web\CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('/checkout/{booking}/pay', [\App\Http\Controllers\Web\CheckoutController::class, 'pay'])->name('checkout.pay');

    // Document uploads (visa applications / package registrations). Files are stored
    // on a private disk and streamed back only through the download route below.
    Route::post('/bookings/{booking}/documents', [\App\Http\Controllers\Web\DocumentController::class, 'store'])->name('documents.store');
    Route::get('/documents/{document}/download', [\App\Http\Controllers\Web\DocumentController::class, 'download'])->name('documents.download');
    Route::delete('/documents/{document}', [\App\Http\Controllers\Web\DocumentController::class, 'destroy'])->name('documents.destroy');

    // Invoice + voucher/e-ticket PDFs (rendered on demand with dompdf).
    Route::get('/invoices/{invoice}/download', [\App\Http\Controllers\Web\InvoiceController::class, 'download'])->name('invoices.download');
    Route::get('/bookings/{booking}/voucher', [\App\Http\Controllers\Web\InvoiceController::class, 'voucher'])->name('bookings.voucher');
});

require __DIR__.'/auth.php';
