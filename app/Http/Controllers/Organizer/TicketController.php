<?php

namespace App\Http\Controllers\Organizer;

use App\Actions\Tickets\CheckTicket;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Event;
use App\Models\Team;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TicketController extends Controller
{
    public function index(Team $team, Event $event): Response
    {
        $this->authorizeEvent($team, $event);

        return Inertia::render('organizer/check-in', ['team' => $team, 'event' => $event]);
    }

    public function store(Request $request, Team $team, Event $event, CheckTicket $check): RedirectResponse
    {
        $this->authorizeEvent($team, $event);
        $data = $request->validate(['code' => ['required', 'string', 'max:64'], 'confirm' => ['required', 'boolean']],
            ['code.required' => 'Введите код билета.', 'code.max' => 'Проверьте код билета.']);
        Inertia::flash('ticketResult', $check->handle($event, $data['code'], $request->user(), $request->boolean('confirm')));

        return back();
    }

    public function show(Team $team, Event $event, Booking $booking): Response
    {
        $this->authorizeEvent($team, $event);
        abort_unless($booking->event_id === $event->id, 404);

        return Inertia::render('bookings/show', ['booking' => $booking->load('event.team', 'tickets', 'user'), 'canCancel' => false, 'organizerTeam' => $team]);
    }

    private function authorizeEvent(Team $team, Event $event): void
    {
        abort_unless($event->team_id === $team->id, 404);
        Gate::authorize('manage', [Event::class, $team]);
    }
}
