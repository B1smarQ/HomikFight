<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class EventController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:255'], 'date' => ['nullable', 'date_format:Y-m-d']]);
        $events = Event::with('team')->where('status', 'published')->where('starts_at', '>', now())
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where('search_title', 'like', '%'.Str::lower($search).'%'))
            ->when($filters['date'] ?? null, fn ($query, $date) => $query->where('starts_on', $date))
            ->withSum(['bookings as occupied' => fn ($query) => $query->where('status', 'confirmed')], 'quantity')
            ->orderBy('starts_at')->orderBy('id')->paginate(12)->withQueryString();

        return Inertia::render('events/index', ['events' => $events, 'filters' => $filters]);
    }

    public function show(Event $event): Response
    {
        abort_unless(Gate::allows('view', $event), 404);

        return Inertia::render('events/show', [
            'event' => $event->load(['team', 'bouts.firstHamster', 'bouts.secondHamster']),
            'available' => $event->availableTickets(),
            'unavailableReason' => $event->bookingUnavailableReason(),
            'requestKey' => (string) Str::uuid(),
        ]);
    }
}
