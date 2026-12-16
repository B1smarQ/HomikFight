<?php

namespace App\Actions\Events;

use App\Models\Event;
use App\Models\Ticket;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CancelEvent
{
    public function handle(Event $event, string $reason): void
    {
        DB::transaction(function () use ($event, $reason) {
            $event->lockForBooking();
            if ($event->status === 'cancelled') {
                return;
            }
            if ($event->status !== 'published' || now()->greaterThanOrEqualTo($event->starts_at)) {
                throw ValidationException::withMessages(['reason' => 'Отменить можно только опубликованное мероприятие до его начала.']);
            }
            $event->update(['status' => 'cancelled', 'cancellation_reason' => $reason]);
            Ticket::whereHas('booking', fn ($query) => $query->where('event_id', $event->id))
                ->update(['status' => 'cancelled']);
            $event->bookings()->where('status', 'confirmed')->update(['status' => 'cancelled', 'cancelled_at' => now()]);
        }, 5);
    }
}
