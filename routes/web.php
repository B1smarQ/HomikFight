<?php

use App\Http\Controllers\BookingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\Organizer\HamsterController;
use App\Http\Controllers\Organizer\TicketController;
use App\Http\Controllers\Teams\TeamInvitationController;
use App\Http\Middleware\EnsureTeamMembership;
use Illuminate\Support\Facades\Route;

Route::get('/', [EventController::class, 'index'])->name('home');
Route::get('events/{event}', [EventController::class, 'show'])->name('events.show');

Route::middleware('auth')->group(function () {
    Route::get('bookings', [BookingController::class, 'index'])->name('bookings.index');
    Route::get('bookings/{booking}', [BookingController::class, 'show'])->name('bookings.show');
    Route::delete('bookings/{booking}', [BookingController::class, 'destroy'])->name('bookings.destroy');
    Route::post('events/{event}/bookings', [BookingController::class, 'store'])
        ->middleware(['verified', 'throttle:bookings'])->name('bookings.store');
});

Route::prefix('organizer/{team}')->name('organizer.')->middleware(['auth', 'verified'])->group(function () {
    Route::resource('events', App\Http\Controllers\Organizer\EventController::class);
    Route::post('events/{event}/publish', [App\Http\Controllers\Organizer\EventController::class, 'publish'])->name('events.publish');
    Route::post('events/{event}/cancel', [App\Http\Controllers\Organizer\EventController::class, 'cancel'])->name('events.cancel');
    Route::resource('hamsters', HamsterController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::get('events/{event}/check-in', [TicketController::class, 'index'])->name('tickets.index');
    Route::post('events/{event}/check-in', [TicketController::class, 'store'])->middleware('throttle:tickets')->name('tickets.store');
    Route::get('events/{event}/bookings/{booking}', [TicketController::class, 'show'])->name('bookings.show');
});

Route::prefix('{current_team}')
    ->middleware(['auth', 'verified', EnsureTeamMembership::class])
    ->group(function () {
        Route::get('dashboard', DashboardController::class)->name('dashboard');
    });

Route::middleware(['auth'])->group(function () {
    Route::post('invitations/{invitation}/accept', [TeamInvitationController::class, 'accept'])->name('invitations.accept');
    Route::delete('invitations/{invitation}', [TeamInvitationController::class, 'decline'])->name('invitations.decline');
});

require __DIR__.'/settings.php';
