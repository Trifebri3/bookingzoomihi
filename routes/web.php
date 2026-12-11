<?php

use App\Http\Controllers\AdminMeetController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SsoController;
use App\Http\Middleware\EnsureMeetAdmin;
use Illuminate\Support\Facades\Route;

Route::get('/login', [SsoController::class, 'redirectToInPortal'])->name('login');
Route::get('/sso/in', [SsoController::class, 'redirectToInPortal'])->name('sso.in');
Route::get('/sso/callback', [SsoController::class, 'callback'])->name('sso.callback');
Route::post('/logout', [SsoController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/', [BookingController::class, 'index'])->name('dashboard');
    Route::get('/api/calendar-events', [BookingController::class, 'calendarEvents'])->name('calendar.events');
    Route::get('/api/availability', [BookingController::class, 'checkAvailability'])->name('bookings.availability');
    Route::post('/bookings', [BookingController::class, 'store'])->name('bookings.store');
    Route::put('/bookings/{booking}', [BookingController::class, 'update'])->name('bookings.update');
    Route::post('/bookings/{booking}/invite', [BookingController::class, 'invite'])->name('bookings.invite');
    Route::post('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');

    Route::middleware(EnsureMeetAdmin::class)->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [AdminMeetController::class, 'index'])->name('index');
        Route::post('/bookings/{booking}/approve', [AdminMeetController::class, 'approve'])->name('bookings.approve');
        Route::post('/bookings/{booking}/reject', [AdminMeetController::class, 'reject'])->name('bookings.reject');
        Route::post('/bookings/{booking}/zoom-details', [AdminMeetController::class, 'updateBookingZoomDetails'])->name('bookings.zoom-details');
        Route::post('/accounts', [AdminMeetController::class, 'storeAccount'])->name('accounts.store');
        Route::put('/accounts/{account}', [AdminMeetController::class, 'updateAccount'])->name('accounts.update');
        Route::post('/hosts', [AdminMeetController::class, 'storeHost'])->name('hosts.store');
        Route::put('/users/{user}', [AdminMeetController::class, 'updateUserRole'])->name('users.role');
        Route::post('/settings', [AdminMeetController::class, 'updateSettings'])->name('settings.update');
        Route::post('/test-email', [AdminMeetController::class, 'sendTestEmail'])->name('test-email');
    });
});
