<?php

namespace App\Actions\Bookings;

use App\Models\Booking;
use App\Models\Event;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CreateBooking
{
    public function handle(User $user, Event $event, int $quantity, string $requestKey): Booking
    {
        return DB::transaction(function () use ($user, $event, $quantity, $requestKey) {
            User::whereKey($user->id)->update(['updated_at' => DB::raw('updated_at')]);
            $user->refresh();
            $event->lockForBooking();
            $existing = Booking::where('user_id', $user->id)->where('request_key', $requestKey)->first();

            if ($existing) {
                if ($existing->event_id !== $event->id || $existing->quantity !== $quantity) {
                    throw ValidationException::withMessages(['quantity' => 'Этот запрос уже использован для другого бронирования. Обновите страницу.']);
                }

                return $existing;
            }

            if (! $user->hasVerifiedEmail() || $quantity < 1 || $quantity > 10) {
                throw ValidationException::withMessages(['quantity' => 'Подтвердите email и выберите от 1 до 10 билетов.']);
            }

            if ($reason = $event->bookingUnavailableReason()) {
                throw ValidationException::withMessages(['quantity' => $reason]);
            }

            $active = $event->bookings()->where('user_id', $user->id)->where('status', 'confirmed')->sum('quantity');
            if ($active + $quantity > 10) {
                throw ValidationException::withMessages(['quantity' => 'На одно мероприятие можно иметь не более 10 действующих билетов.']);
            }

            $available = $event->availableTickets();
            if ($available < $quantity) {
                throw ValidationException::withMessages(['quantity' => "Недостаточно мест. Сейчас доступно: {$available}."]);
            }

            $booking = $event->bookings()->create([
                'user_id' => $user->id,
                'quantity' => $quantity,
                'number' => 'HB-'.Str::upper(Str::random(16)),
                'request_key' => $requestKey,
                'status' => 'confirmed',
            ]);
            for ($i = 0; $i < $quantity; $i++) {
                $booking->tickets()->create(['code' => bin2hex(random_bytes(24)), 'status' => 'valid']);
            }

            return $booking;
        }, 5);
    }
}
