<?php

namespace App\Actions\Tickets;

use App\Models\Event;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CheckTicket
{
    /** @return array{status: string, message: string, code: string, checked_in_at: ?string, can_check_in: bool} */
    public function handle(Event $event, string $code, User $employee, bool $confirm = false): array
    {
        return DB::transaction(function () use ($event, $code, $employee, $confirm) {
            $event->lockForBooking();
            $ticket = Ticket::with('booking')->where('code', $code)->first();
            $inWindow = now()->greaterThanOrEqualTo($event->starts_at->subHour()) && now()->lessThan($event->ends_at);
            [$status, $message] = match (true) {
                $ticket === null => ['not_found', 'Билет не найден. Проверьте код.'],
                $ticket->booking->event_id !== $event->id => ['wrong_event', 'Билет относится к другому мероприятию.'],
                $event->status !== 'published', $ticket->status === 'cancelled', $ticket->booking->status === 'cancelled' => ['cancelled', 'Билет отменён. Вход запрещён.'],
                $ticket->status === 'used' => ['used', 'Билет уже использован. Повторный вход запрещён.'],
                ! $inWindow => ['outside_window', 'Вход открыт за час до начала и до окончания мероприятия.'],
                default => ['valid', 'Билет действителен. Можно подтвердить вход.'],
            };
            if ($status === 'valid' && $confirm) {
                $ticket->update(['status' => 'used', 'checked_in_at' => now(), 'checked_in_by' => $employee->id]);
                [$status, $message] = ['checked_in', 'Вход зарегистрирован.'];
            }

            return ['status' => $status, 'message' => $message, 'code' => $code,
                'checked_in_at' => $ticket && $ticket->booking->event_id === $event->id ? $ticket->checked_in_at?->toISOString() : null,
                'can_check_in' => $status === 'valid'];
        }, 5);
    }
}
