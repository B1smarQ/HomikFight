<?php

namespace App\Actions\Bookings;

use App\Models\Booking;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CancelBooking
{
    public function handle(Booking $booking): void
    {
        DB::transaction(function () use ($booking) {
            $event = $booking->event->lockForBooking();
            $booking->refresh();
            if ($booking->status === 'cancelled') {
                return;
            }
            if (now()->greaterThanOrEqualTo($event->starts_at) || $booking->tickets()->where('status', 'used')->exists()) {
                throw ValidationException::withMessages(['booking' => 'Нельзя отменить бронирование после начала мероприятия или использования билета.']);
            }
            $booking->update(['status' => 'cancelled', 'cancelled_at' => now()]);
            $booking->tickets()->update(['status' => 'cancelled']);
        }, 5);
    }
}
